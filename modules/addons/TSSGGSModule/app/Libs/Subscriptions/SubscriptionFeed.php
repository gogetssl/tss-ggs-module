<?php

namespace TSSGGSModule\App\Libs\Subscriptions;

use TSSGGSModule\App\Models\AcmeSubscription;
use TSSGGSModule\App\Models\AisSubscription;
use WHMCS\Database\Capsule;

/**
 * Subscriptions reported by GET /services/updates (SUB-5): the feed lists only the item ID, category and status of
 * what changed at the vendor; each reported subscription of this install is then read again (details, links, EAB).
 * Same flow as the TLS orders of the SSLCertificates cron.
 */
class SubscriptionFeed
{
    /** feed category => kind of subscription (GoGetSSL names ACME "acme", TheSSLStore "caas") */
    const KINDS = ['caas' => 'caas', 'acme' => 'caas', 'ais' => 'ais'];

    /** vendor => kind => item ID => reported status */
    private $reported = [];

    /** the kind of subscription of a feed entry, '' when it is not a subscription */
    public static function kindOf(array $update): string
    {
        return self::KINDS[strtolower(trim((string)($update['category'] ?? '')))] ?? '';
    }

    /** keeps a reported subscription; false for anything else (TLS and the other orders have their own handling) */
    public function add(string $vendor, array $update): bool
    {
        $kind = self::kindOf($update);
        if($kind === '' || (int)($update['id'] ?? 0) <= 0)
        {
            return false;
        }
        $this->reported[strtolower($vendor)][$kind][(int)$update['id']] = (string)($update['status'] ?? '');

        return true;
    }

    /** vendor => kind => item IDs */
    public function reported(): array
    {
        return array_map(function ($kinds) { return array_map('array_keys', $kinds); }, $this->reported);
    }

    /**
     * Reads every reported subscription of this install again.
     *
     * @return array [service IDs read, service ID => error]
     */
    public function refresh(): array
    {
        $read   = [];
        $failed = [];
        foreach($this->services() as $serviceId => $kind)
        {
            \TSSGGSModule\App\Libs\Support\TraceId::nextItem();
            try
            {
                $kind === 'caas' ? AcmeHelpers::refreshAcmeCertificateDetails($serviceId) : AisHelpers::refreshAisDetails($serviceId);
                $read[] = $serviceId;
            }
            catch(\Throwable $e)
            {
                $failed[$serviceId] = $e->getMessage();
            }
        }

        return [$read, $failed];
    }

    /** service ID => kind, for the reported item IDs of this install, each under the vendor that reported it */
    public function services(): array
    {
        $services = [];
        foreach($this->reported as $vendor => $kinds)
        {
            foreach($kinds as $kind => $items)
            {
                $ids = array_map('intval', array_keys($items));
                if($kind === 'caas')
                {
                    // the item ID, or the order ID of subscriptions saved before the item ID was stored (TheSSLStore: the same number)
                    $rows = AcmeSubscription::query()->whereIn('acme_id', $ids)->orWhere(function ($q) use ($ids) {
                        $q->where(function ($q) { $q->whereNull('acme_id')->orWhere('acme_id', 0); })->whereIn('api_order_id', $ids);
                    })->pluck('service_id')->all();
                }
                else
                {
                    $rows = AisSubscription::query()->whereIn('ais_item_id', $ids)->pluck('service_id')->all();
                }
                foreach(self::ofVendor(array_map('intval', $rows), $vendor) as $serviceId)
                {
                    $services[$serviceId] = $kind;
                }
            }
        }

        return $services;
    }

    /** the services whose product belongs to this vendor (item IDs of the two vendors can be the same number) */
    protected static function ofVendor(array $serviceIds, string $vendor): array
    {
        if(!$serviceIds)
        {
            return [];
        }

        return array_map('intval', Capsule::table('tblhosting')
            ->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->whereIn('tblhosting.id', $serviceIds)
            ->whereRaw('LOWER(tblproducts.configoption1) = ?', [strtolower($vendor)])
            ->pluck('tblhosting.id')->all());
    }
}
