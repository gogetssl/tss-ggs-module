<?php

namespace TSSGGSModule\App\Migration;

use TSSGGSModule\App\Libs\Certificates\IncompleteOrder;
use TSSGGSModule\App\Libs\ProductLines\GatewayOrderService;
use WHMCS\Database\Capsule;

/**
 * What was sold on this module after a completed migration. A rollback puts the products and the orders back as they were
 * before the run, so certificates ordered or renewed since would be paid at the vendor and unknown to the legacy module:
 * such a run is not rolled back any more.
 */
class SalesSince
{
    /** rows the module writes when it renews a service, or takes a paid renewal that waits for the client's details */
    const RENEWALS = ['renewOrder', 'renewalDone', 'renewalPending'];

    /** @return array ['orders' => int, 'renewals' => int] services ordered / renewed since the run (0 while it is not completed) */
    public static function count(array $run): array
    {
        if(($run['status'] ?? '') !== Store::RUN_COMPLETED)
        {
            return ['orders' => 0, 'renewals' => 0];
        }
        // the switch, not the end of the run: the first orders may arrive while it is still verified
        $since = (string)(($run['summary']['switched_at'] ?? '') ?: ($run['finished_at'] ?? ''));

        // SSL orders added after the switch: services sold on this module
        $services = isset($run['summary']['snapshot_max_order_id'])
            ? Capsule::table('tblsslorders')->where('module', Writer::MODULE)->where('id', '>', (int)$run['summary']['snapshot_max_order_id'])->pluck('serviceid')->all()
            : [];
        // subscriptions ordered for services that were not configured yet
        foreach([Writer::tAcme(), Writer::tAis()] as $table)
        {
            $services = array_merge($services, Capsule::table($table)->where('created_at', '>', $since)->pluck('service_id')->all());
        }

        $rows = [];
        foreach(Capsule::table(Writer::tRequests())->where('created_at', '>', $since)
                    ->whereIn('name', array_merge(['addOrder'], self::RENEWALS, GatewayOrderService::requestNames()))->get(['serviceid', 'name', 'request']) as $row)
        {
            if($row->name !== 'addOrder' || !IncompleteOrder::isMigratedPurchase((string)$row->request))
            {
                $rows[] = [(int)$row->serviceid, (string)$row->name];
            }
        }

        return self::summarise($services, $rows);
    }

    /**
     * @param array $services services with an order placed since
     * @param array $rows     [service, name] of the request rows written since
     */
    public static function summarise(array $services, array $rows): array
    {
        $orders   = array_fill_keys(array_map('intval', $services), true);
        $renewals = [];
        foreach($rows as [$serviceId, $name])
        {
            if(in_array($name, self::RENEWALS, true))
            {
                $renewals[$serviceId] = true;
            }
            else
            {
                $orders[$serviceId] = true;
            }
        }

        return ['orders' => count($orders), 'renewals' => count(array_diff_key($renewals, $orders))];
    }
}
