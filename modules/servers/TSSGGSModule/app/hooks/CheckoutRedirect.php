<?php

namespace TSSGGSModule\Server\app\hooks;

use TSSGGSModule\Server\Text;
use WHMCS\Database\Capsule;

/**
 * After the order: the client goes straight to the certificate instead of "Continue To Client Area".
 *
 * WHMCS hooks ShoppingCartCheckoutCompletePage (the order confirmation page, registered in hooks.php) and
 * ClientAreaFooterOutput (the invoice page a payment gateway sends the client back to, ?paymentsuccess=true).
 * Only once the order is paid (or costs nothing): an unpaid order keeps the WHMCS way to its invoice.
 *   one certificate of this module      the page says so and opens the certificate's page after a few seconds
 *   several                             a "Set up" link per certificate
 *   none (other products only)          nothing changes
 */
class CheckoutRedirect
{
    /** seconds before the certificate's page opens */
    const DELAY = 3;

    /** ShoppingCartCheckoutCompletePage: [orderid, invoiceid, ispaid, ...] */
    public static function complete($vars)
    {
        try
        {
            if(empty($vars['ispaid']) || (int)($vars['orderid'] ?? 0) <= 0)
            {
                return '';
            }

            return self::output(self::services(function($query) use ($vars) {
                $query->where('tblhosting.orderid', (int)$vars['orderid']);
            }));
        }
        catch(\Throwable $e)
        {
            // never in the way of the order
            return '';
        }
    }

    /** ClientAreaFooterOutput: the invoice page after a payment through the gateway's own site */
    public static function invoice($vars)
    {
        try
        {
            if(($vars['filename'] ?? '') !== 'viewinvoice' || empty($_GET['paymentsuccess']) || (int)($_GET['id'] ?? 0) <= 0)
            {
                return '';
            }
            $invoice = Capsule::table('tblinvoices')->where('id', (int)$_GET['id'])->first(['id', 'userid', 'status']);
            if(!$invoice || $invoice->status !== 'Paid' || (int)$invoice->userid !== self::clientId())
            {
                return '';
            }
            $serviceIds = Capsule::table('tblinvoiceitems')->where('invoiceid', (int)$invoice->id)->where('type', 'Hosting')->pluck('relid')->all();
            if(!$serviceIds)
            {
                return '';
            }

            return self::output(self::services(function($query) use ($serviceIds) {
                $query->whereIn('tblhosting.id', array_map('intval', $serviceIds));
            }), true);
        }
        catch(\Throwable $e)
        {
            return '';
        }
    }

    /** @return array[] [id, product, domain] of the logged in client's services of this module the condition picks */
    protected static function services(callable $where): array
    {
        $clientId = self::clientId();
        if($clientId <= 0)
        {
            return [];
        }
        $query = Capsule::table('tblhosting')
            ->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->where('tblhosting.userid', $clientId)
            ->where('tblproducts.servertype', basename(dirname(__DIR__, 2)))
            ->whereNotIn('tblhosting.domainstatus', ['Cancelled', 'Terminated', 'Fraud'])
            ->orderBy('tblhosting.id');
        $where($query);

        $services = [];
        foreach($query->get(['tblhosting.id', 'tblhosting.domain', 'tblproducts.name']) as $row)
        {
            $services[] = ['id' => (int)$row->id, 'product' => (string)$row->name, 'domain' => (string)$row->domain];
        }

        return $services;
    }

    /**
     * @param bool $standalone the invoice page has no place for it: the box is put above the invoice by script
     */
    protected static function output(array $services, bool $standalone = false): string
    {
        if(!$services)
        {
            return '';
        }
        $url = function($id) {
            return 'clientarea.php?action=productdetails&id=' . (int)$id;
        };
        $name = function(array $service) {
            return htmlspecialchars($service['product'] . ($service['domain'] !== '' ? ' - ' . $service['domain'] : ''), ENT_QUOTES, 'UTF-8');
        };

        if(count($services) === 1)
        {
            $service = $services[0];
            $html    = '<div class="alert alert-success text-center tssggs-after-order" role="status">'
                . '<p><strong>' . Text::get('checkoutRedirect', 'oneTitle') . '</strong></p>'
                . '<p>' . $name($service) . '</p>'
                . '<p>' . Text::get('checkoutRedirect', 'oneOpening') . '</p>'
                . '<a class="btn btn-success" href="' . $url($service['id']) . '">' . Text::get('checkoutRedirect', 'setUpNow') . '</a>'
                . '</div>'
                . '<script>setTimeout(function () { window.location.href = ' . json_encode($url($service['id'])) . '; }, ' . (self::DELAY * 1000) . ');</script>';
        }
        else
        {
            $rows = '';
            foreach($services as $service)
            {
                $rows .= '<li style="margin:6px 0"><a class="btn btn-default btn-sm" href="' . $url($service['id']) . '">' . Text::get('checkoutRedirect', 'setUp') . '</a> ' . $name($service) . '</li>';
            }
            $html = '<div class="alert alert-success tssggs-after-order" role="status">'
                . '<p><strong>' . Text::get('checkoutRedirect', 'manyTitle') . '</strong></p>'
                . '<ul class="list-unstyled" style="margin:0">' . $rows . '</ul>'
                . '</div>';
        }

        if(!$standalone)
        {
            return $html;
        }

        // the invoice page: shown on top of the page content
        return '<script>(function () { var box = document.createElement("div"); box.innerHTML = ' . json_encode(preg_replace('#<script>.*</script>#s', '', $html)) . ';'
            . ' var main = document.querySelector("#main-body .container, .invoice-container, #main-body, body"); main.insertBefore(box, main.firstChild); })();</script>'
            . (count($services) === 1 ? '<script>setTimeout(function () { window.location.href = ' . json_encode($url($services[0]['id'])) . '; }, ' . (self::DELAY * 1000) . ');</script>' : '');
    }

    protected static function clientId(): int
    {
        if(class_exists('\WHMCS\Session') && (int)\WHMCS\Session::get('uid') > 0)
        {
            return (int)\WHMCS\Session::get('uid');
        }

        return (int)($_SESSION['uid'] ?? 0);
    }
}
