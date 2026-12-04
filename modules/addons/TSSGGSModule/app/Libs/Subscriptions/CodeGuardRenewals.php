<?php

namespace TSSGGSModule\App\Libs\Subscriptions;

use TSSGGSModule\App\Helpers\EmailTemplates;
use TSSGGSModule\App\Libs\Billing\RenewalPolicy;
use TSSGGSModule\App\Libs\Certificates\CertificateService;
use TSSGGSModule\App\Libs\ProductLines\CodeGuardService;
use TSSGGSModule\App\Libs\Support\GeneralSettings;
use TSSGGSModule\App\Models\Request;
use WHMCS\Database\Capsule;

/**
 * Renewal of CodeGuard licences: a CodeGuard licence is a subscription (TheSSLStore sales, 2026-12-01). TheSSLStore
 * renews it by itself on its renewal date (subscription.next_renewal, monthly or yearly as ordered) and charges the
 * reseller until it is cancelled; nothing is ordered for a renewal. The module bills the client with the settings of
 * Settings > Automated SSL > Renewals (Subscription Billing), like ACME and Plan + Automate:
 *  - the service falls due on TheSSLStore's renewal date (WHMCS's next due date follows it);
 *  - the renewal invoice is created "Days Before The Subscription Renews" before it, due after the payment term;
 *  - paid: WHMCS renews the service (next due date one billing cycle on), TheSSLStore renews the licence on its date
 *    and the new date is read once that date has come;
 *  - still unpaid after its due date, from the day before the renewal: the licence is deleted at TheSSLStore (the
 *    reseller is not charged for a period nobody paid), the service terminated ("Terminate Unpaid Subscriptions") and
 *    the open renewal invoice cancelled.
 *
 * The services stay recurring WHMCS products (monthly or yearly, as TheSSLStore sells them; upgrades work as usual).
 * WHMCS's own invoicing is kept away from them like from every service of the module.
 */
class CodeGuardRenewals
{
    /** a next due date within this many days of the renewal date is the same renewal (WHMCS's and the vendor's day differ) */
    const SAME_RENEWAL_DAYS = 7;

    /** Returns the errors of the run ([service id => message]) */
    public static function run(array $settings)
    {
        $errors = [];
        $ids    = Request::where('name', CodeGuardService::REQUEST_NAME)->pluck('serviceid');
        foreach($ids as $serviceId)
        {
            \TSSGGSModule\App\Libs\Support\TraceId::nextItem();
            try
            {
                self::handle((int)$serviceId, $settings);
            }
            catch(\Throwable $e)
            {
                // one licence must not stop the others
                $errors[(int)$serviceId] = $e->getMessage();
                CertificateService::event((int)$serviceId, 'error', '[Subscription] CodeGuard renewal handling failed: ' . $e->getMessage());
            }
        }

        return $errors;
    }

    /**
     * @return string what was done (for the tests): '' nothing, 'aligned', 'invoiced', 'terminated', 'paid'
     */
    public static function handle($serviceId, array $settings, $today = null)
    {
        $today   = $today ?: date('Y-m-d');
        $service = Capsule::table('tblhosting')->where('id', (int)$serviceId)->first(['id', 'packageid', 'domainstatus', 'billingcycle', 'nextduedate']);
        if(!$service || !in_array($service->domainstatus, ['Active', 'Suspended'], true)
            || in_array($service->billingcycle, ['One Time', 'Free Account'], true) || !CodeGuardService::isCodeGuardWhmcsProduct($service->packageid))
        {
            return '';
        }

        $stored = CodeGuardService::stored($serviceId);
        if(empty($stored['itemId']) || in_array($stored['status'] ?? '', array_diff(CodeGuardService::FINAL_STATUSES, ['active']), true))
        {
            return '';
        }

        // the renewal date has come (or is not known yet): TheSSLStore renewed the licence - read the new date
        $renewal = CodeGuardService::renewalDate($stored);
        if($renewal === '' || $renewal <= $today)
        {
            $stored  = CodeGuardService::refresh($serviceId);
            $renewal = CodeGuardService::renewalDate($stored);
            if($renewal === '' || in_array($stored['status'] ?? '', array_diff(CodeGuardService::FINAL_STATUSES, ['active']), true))
            {
                return '';
            }
        }

        $due  = substr((string)$service->nextduedate, 0, 10);
        $paid = $due !== '' && $due > date('Y-m-d', strtotime('+' . self::SAME_RENEWAL_DAYS . ' days', strtotime($renewal)));
        if($paid)
        {
            // the renewal is paid (WHMCS moved the due date one cycle on): TheSSLStore renews on its date
            return 'paid';
        }

        // the service falls due on the renewal date
        $done = '';
        if($due !== $renewal)
        {
            Capsule::table('tblhosting')->where('id', (int)$serviceId)->update(['nextduedate' => $renewal, 'nextinvoicedate' => $renewal]);
            CertificateService::event($serviceId, 'info', '[Subscription] Due date set to the CodeGuard renewal date ' . $renewal . ' (was ' . ($due ?: '-') . ')');
            $done = 'aligned';
        }

        // an unpaid renewal invoice past its due date ends the licence the day before TheSSLStore renews it
        if(!self::settingOff($settings, 'terminateUnpaidSubscriptions') && self::overdueRenewalInvoice($serviceId, $today)
            && $today >= date('Y-m-d', strtotime('-1 day', strtotime($renewal))))
        {
            self::terminate($serviceId);

            return 'terminated';
        }

        // the renewal invoice, from N days before the renewal date
        if(RenewalPolicy::invoicing(RenewalPolicy::SUBSCRIPTION) && RenewalPolicy::invoiceDue(RenewalPolicy::SUBSCRIPTION, $renewal, $today))
        {
            require_once dirname(__DIR__, 5) . DIRECTORY_SEPARATOR . 'servers' . DIRECTORY_SEPARATOR . 'TSSGGSModule' . DIRECTORY_SEPARATOR . 'Boot.php';
            $invoiceId = (new \TSSGGSModule\Server\app\services\InvoiceRenew())->createAutoInvoice($serviceId, RenewalPolicy::SUBSCRIPTION);
            if($invoiceId)
            {
                CertificateService::event($serviceId, 'info', '[Subscription] CodeGuard renewal invoice #' . (int)$invoiceId . ' created (TheSSLStore renews on ' . $renewal . ')');
                if(in_array(strtolower((string)($settings['recurringSendExpirationNotificationsSubscription'] ?? '')), ['1', 'on', 'yes', 'true'], true))
                {
                    $daysLeft = (int)round((strtotime($renewal) - strtotime($today)) / 86400);
                    EmailTemplates::sendEmail(EmailTemplates::EXPIRATION_TEMPLATE, $serviceId, ['expireDaysLeft' => $daysLeft]);
                }

                return 'invoiced';
            }
        }

        return $done;
    }

    /**
     * An unpaid renewal invoice of the service whose due date has passed. One paid but still "Payment Pending" counts
     * only once the reseller's wait for it is over (RenewalPolicy::pendingWait; 0 = at once).
     */
    protected static function overdueRenewalInvoice($serviceId, $today)
    {
        $wait = RenewalPolicy::pendingWait(RenewalPolicy::SUBSCRIPTION);

        return Capsule::table('tblinvoiceitems')
            ->join('tblinvoices', 'tblinvoices.id', '=', 'tblinvoiceitems.invoiceid')
            ->where('tblinvoiceitems.type', 'Hosting')
            ->where('tblinvoiceitems.relid', (int)$serviceId)
            ->where(function($overdue) use ($wait, $today) {
                $overdue->where(function($unpaid) use ($today) {
                    $unpaid->where('tblinvoices.status', 'Unpaid')->where('tblinvoices.duedate', '<', $today);
                })->orWhere(function($pending) use ($wait, $today) {
                    $pending->where('tblinvoices.status', 'Payment Pending')
                            ->where('tblinvoices.duedate', '<', date('Y-m-d', strtotime('-' . $wait . ' days', strtotime($today))));
                });
            })
            ->exists();
    }

    /**
     * Deletes the licence at TheSSLStore and terminates the service. When TheSSLStore can not be reached the service
     * stays open and it is tried again on the next run; after the renewal date the administrator is told to delete it
     * by hand (TheSSLStore has charged the next period by then).
     */
    protected static function terminate($serviceId)
    {
        try
        {
            CodeGuardService::cancel($serviceId, 'Renewal invoice not paid');
        }
        catch(\Throwable $e)
        {
            $renewal = CodeGuardService::renewalDate(CodeGuardService::stored($serviceId));
            if($renewal === '' || $renewal >= date('Y-m-d'))
            {
                throw $e;
            }
            GeneralSettings::activity('CodeGuard licence of service #' . (int)$serviceId . ' could not be deleted at TheSSLStore after its renewal invoice was not paid - delete it manually: ' . $e->getMessage());
        }

        Capsule::table('tblhosting')->where('id', (int)$serviceId)->update(['domainstatus' => 'Terminated', 'termination_date' => date('Y-m-d')]);
        CertificateService::event($serviceId, 'info', '[Subscription] Renewal invoice not paid: CodeGuard licence deleted at TheSSLStore, service terminated');

        // the period the renewal invoice asks for will not come: the client is not asked to pay it any more
        SubscriptionBilling::cancelOpenRenewalInvoices($serviceId);
    }

    protected static function settingOff(array $settings, $key)
    {
        return isset($settings[$key]) && in_array(strtolower((string)$settings[$key]), ['', '0', 'off', 'false'], true);
    }
}
