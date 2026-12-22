<?php

namespace TSSGGSModule\App\Libs\Billing;

use TSSGGSModule\App\Libs\Certificates\AddonCertificates;
use TSSGGSModule\App\Libs\Certificates\IncompleteOrder;
use TSSGGSModule\App\Libs\Logs\Logger;
use TSSGGSModule\App\Libs\ProductLines\GatewayOrderService;
use TSSGGSModule\App\Models\Request;
use WHMCS\Database\Capsule;

/**
 * One payment renews a service once. WHMCS lets an administrator repeat a renewal (Retry in the Module Queue, the Renew
 * button) also when it was done already, and each run would buy another certificate at the vendor. A renewal that was
 * placed is remembered with the last payment of the service; the next one needs a newer payment.
 *
 * Not refused: a renewal whose order ended without a certificate (cancelled, rejected ...), and one without an invoice
 * once the previous renewal is older than PERIOD (a service renewed by hand every year).
 */
class RenewalGuard
{
    const NAME = 'renewalDone';

    /** seconds a renewal counts without a new payment: under the shortest order (12 months) less its longest lead */
    const PERIOD = 300 * 86400;

    /** the renewal's order ended without a certificate: it may be placed again */
    const ENDED = ['cancelled', 'canceled', 'rejected', 'failed', 'revoked', 'refunded'];

    /** throws when the service was renewed already for its last payment */
    public static function check(int $serviceId): void
    {
        $row = Request::where('serviceid', $serviceId)->where('name', self::NAME)->orderBy('id', 'desc')->first();
        if(!$row)
        {
            return;
        }
        $done   = json_decode((string)$row->request, true) ?: [];
        $target = (int)($done['target'] ?? 0) ?: $serviceId;
        if(self::covers($done, self::lastPayment($serviceId), self::orderStatus($target), time()))
        {
            throw new \Exception('this service was already renewed on ' . date('Y-m-d H:i', (int)$done['at'])
                . ($target !== $serviceId ? ' as service #' . $target : '') . ' and has no newer paid invoice, so nothing was ordered. To renew it once more, create and pay a new renewal invoice');
        }
    }

    /**
     * Whether the renewal done covers this one
     *
     * @param array  $done    what remember() stored: at, invoice, target
     * @param int    $payment the service's last paid invoice (0: none)
     * @param string $status  status of the order that renewal placed
     */
    public static function covers(array $done, int $payment, string $status, int $now): bool
    {
        if(empty($done['at']) || $now - (int)$done['at'] >= self::PERIOD)
        {
            return false;
        }

        return $payment === (int)($done['invoice'] ?? 0) && !in_array(strtolower($status), self::ENDED, true);
    }

    /** the renewal is placed ($target: the service that carries it). Never fails: the order exists already */
    public static function remember(int $serviceId, int $target): void
    {
        try
        {
            Request::updateOrInsert(['serviceid' => $serviceId, 'name' => self::NAME], [
                'request'    => json_encode(['at' => time(), 'invoice' => self::lastPayment($serviceId), 'target' => $target]),
                'status'     => 'done',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        catch(\Throwable $e)
        {
            Logger::error('The renewal could not be remembered: ' . $e->getMessage(), ['service' => $serviceId]);
        }
    }

    /** the invoice of the service (or of the product addon it belongs to) that was paid last, 0 when there is none */
    protected static function lastPayment(int $serviceId): int
    {
        $addon = AddonCertificates::addonOf($serviceId);

        return (int)Capsule::table('tblinvoiceitems')
            ->join('tblinvoices', 'tblinvoices.id', '=', 'tblinvoiceitems.invoiceid')
            ->where('tblinvoiceitems.type', $addon ? 'Addon' : 'Hosting')
            ->where('tblinvoiceitems.relid', $addon ?: $serviceId)
            ->where('tblinvoices.status', 'Paid')
            ->orderBy('tblinvoices.datepaid', 'desc')
            ->orderBy('tblinvoices.id', 'desc')
            ->value('tblinvoices.id');
    }

    /** status of the service's current order; while the renewal waits for the client's details: of the one bought for it */
    protected static function orderStatus(int $serviceId): string
    {
        $type = GatewayOrderService::typeOfProduct((int)Capsule::table('tblhosting')->where('id', $serviceId)->value('packageid'));
        $name = $type ? $type::REQUEST_NAME : 'certificate';
        if(!$type && Request::where('serviceid', $serviceId)->where('name', 'renewalPending')->exists())
        {
            $name = IncompleteOrder::REQUEST;
        }

        return (string)Request::where('serviceid', $serviceId)->where('name', $name)->orderBy('id', 'desc')->value('status');
    }
}
