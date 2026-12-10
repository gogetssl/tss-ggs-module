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
 * An upgrade (upgrade.php, e.g. more SAN names) that is paid: the page opens the certificate again, where the
 * client adds the new names.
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

    /** ClientAreaFooterOutput: the invoice page after a payment through the gateway's own site, and a paid upgrade */
    public static function invoice($vars)
    {
        try
        {
            if(($vars['filename'] ?? '') === 'upgrade')
            {
                return self::upgrade($vars);
            }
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

    /** the confirmation page of a paid upgrade: back to the upgraded certificate */
    protected static function upgrade($vars): string
    {
        $orderId = (int)($vars['orderid'] ?? 0);
        if($orderId <= 0)
        {
            return '';
        }
        $order = Capsule::table('tblorders')->where('id', $orderId)->where('userid', self::clientId())->first(['id', 'invoiceid']);
        if(!$order)
        {
            return '';
        }
        $paid = empty($vars['ispaid']) ? false : true;
        if(!$paid && (int)$order->invoiceid > 0)
        {
            $paid = Capsule::table('tblinvoices')->where('id', (int)$order->invoiceid)->value('status') === 'Paid';
        }
        if(!$paid && (int)$order->invoiceid > 0)
        {
            return '';
        }
        $serviceIds = Capsule::table('tblupgrades')->where('orderid', $orderId)->pluck('relid')->all();
        if(!$serviceIds)
        {
            return '';
        }

        return self::output(self::services(function($query) use ($serviceIds) {
            $query->whereIn('tblhosting.id', array_map('intval', $serviceIds));
        }), true, true);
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
        foreach($query->get(['tblhosting.id', 'tblhosting.domain', 'tblproducts.name', 'tblhosting.domainstatus']) as $row)
        {
            $services[] = [
                'id'      => (int)$row->id,
                'product' => (string)$row->name,
                'domain'  => (string)$row->domain,
                // WHMCS has set the service up (Active): only then is the certificate's set-up page there
                'ready'   => (string)$row->domainstatus === 'Active',
            ];
        }

        return $services;
    }

    /**
     * @param bool $standalone the invoice / upgrade page has no place for it: the box is put above the page by script
     * @param bool $upgrade    a paid upgrade of a certificate that is set up already
     */
    protected static function output(array $services, bool $standalone = false, bool $upgrade = false): string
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

        $style = '<style>.tssggs-after-order{max-width:640px;margin:0 auto 20px;padding:18px 20px;border:1px solid #cfe9d8;border-left:4px solid #17803d;border-radius:10px;background:#f3faf5;color:#1d2939;text-align:left}'
            . '.tssggs-after-order p{margin:0 0 8px}.tssggs-after-order ul{list-style:none;margin:10px 0 0;padding:0}'
            . '.tssggs-after-order li{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 0;border-top:1px solid #d9eee0}'
            . '.tssggs-after-order li span{min-width:0;overflow-wrap:anywhere}.tssggs-after-order .btn{flex:none}</style>';

        // a service WHMCS has not set up yet (the product waits for the order to be accepted by hand) has no set-up
        // page: it is listed as waiting, without a button, and the page does not open it
        $ready = array_values(array_filter($services, function($service) use ($upgrade) {
            return $upgrade || !empty($service['ready']);
        }));
        if(count($ready) !== count($services))
        {
            $rows = '';
            foreach($services as $service)
            {
                $rows .= '<li><span>' . $name($service) . '</span>'
                    . (in_array($service, $ready, true)
                        ? '<a class="btn btn-default btn-sm" href="' . $url($service['id']) . '">' . Text::get('checkoutRedirect', 'setUp') . '</a>'
                        : '<em style="color:#667085;flex:none;">' . Text::get('checkoutRedirect', 'waitingShort') . '</em>')
                    . '</li>';
            }
            $html = $style . '<div class="tssggs-after-order" role="status">'
                . '<p><strong>' . Text::get('checkoutRedirect', $ready ? 'mixedTitle' : 'waitingTitle') . '</strong></p>'
                . '<p>' . Text::get('checkoutRedirect', 'waitingNote') . '</p>'
                . '<ul>' . $rows . '</ul>'
                . '</div>';

            return $standalone
                ? '<script>(function () { var box = document.createElement("div"); box.innerHTML = ' . json_encode($html) . ';'
                    . ' var main = document.querySelector("#main-body .container, .invoice-container, #main-body, body"); main.insertBefore(box, main.firstChild); })();</script>'
                : $html;
        }

        if(count($services) === 1)
        {
            $service = $services[0];
            $html    = $style . '<div class="tssggs-after-order" role="status">'
                . '<p><strong>' . Text::get('checkoutRedirect', $upgrade ? 'upgradeTitle' : 'oneTitle') . '</strong></p>'
                . '<p>' . $name($service) . '</p>'
                . '<p>' . Text::get('checkoutRedirect', 'oneOpening') . '</p>'
                . '<a class="btn btn-success" href="' . $url($service['id']) . '">' . Text::get('checkoutRedirect', $upgrade ? 'openCertificate' : 'setUpNow') . '</a>'
                . '</div>'
                . '<script>setTimeout(function () { window.location.href = ' . json_encode($url($service['id'])) . '; }, ' . (self::DELAY * 1000) . ');</script>';
        }
        else
        {
            $rows = '';
            foreach($services as $service)
            {
                $rows .= '<li><span>' . $name($service) . '</span><a class="btn btn-default btn-sm" href="' . $url($service['id']) . '">' . Text::get('checkoutRedirect', $upgrade ? 'openCertificate' : 'setUp') . '</a></li>';
            }
            $html = $style . '<div class="tssggs-after-order" role="status">'
                . '<p><strong>' . Text::get('checkoutRedirect', $upgrade ? 'upgradeTitle' : 'manyTitle') . '</strong></p>'
                . '<ul>' . $rows . '</ul>'
                . '</div>';
        }

        if(!$standalone)
        {
            return $html;
        }

        // the invoice page: shown on top of the page content
        return '<script>(function () { var box = document.createElement("div"); box.innerHTML = ' . json_encode(preg_replace('#<script>.*</script>#s', '', $html)) . ';'
            . ' var main = document.querySelector(' . json_encode($upgrade ? '.primary-content, #main-body .container, body' : '#main-body .container, .invoice-container, #main-body, body') . '); main.insertBefore(box, main.firstChild); })();</script>'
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
