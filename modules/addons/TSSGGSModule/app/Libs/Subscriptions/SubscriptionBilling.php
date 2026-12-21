<?php

namespace TSSGGSModule\App\Libs\Subscriptions;

use TSSGGSModule\App\Models\AcmeSubscription;
use TSSGGSModule\App\Models\AcmeSubscriptionDomain;
use TSSGGSModule\App\Models\AisSubscription;
use WHMCS\Database\Capsule;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use TSSGGSModule\App\Libs\Certificates\CertificateService;
use TSSGGSModule\App\Libs\Billing\RenewalPolicy;

/**
 * Money rules of the subscription products (ACME and Plan + Automate), the same for both vendors:
 *  - a subscription cancelled within REFUND_DAYS of its order is refunded in full (the order and the domain slots bought
 *    since); a renewal is never refunded;
 *  - domain slots bought within the last REFUND_DAYS are refunded when the subscription is cancelled, and can be given
 *    back (downgrade) only within that window;
 *  - a domain removed within REFUND_DAYS of being added frees its slot (see the ACME domain list).
 */
class SubscriptionBilling
{
    const REFUND_DAYS = 30;

    /** credit description of a refund; the invoice number keeps a second cancellation from crediting twice */
    const CREDIT_PREFIX = 'Subscription refund for invoice #';
    /** the prefix of the credits written before 1.4 (ACME only) */
    const OLD_CREDIT_PREFIX = 'ACME refund for invoice #';

    /** the whole order is still refundable: the service was ordered at most REFUND_DAYS ago */
    public static function orderRefundable($serviceId)
    {
        $regdate = (string)Capsule::table('tblhosting')->where('id', (int)$serviceId)->value('regdate');

        return $regdate !== '' && $regdate !== '0000-00-00' && strtotime($regdate) >= strtotime('-' . self::REFUND_DAYS . ' days', strtotime(date('Y-m-d')));
    }

    /** date of the last paid purchase of domain slots (configurable option upgrade), else the order date */
    public static function lastSlotPurchase($serviceId)
    {
        $date = Capsule::table('tblupgrades')
            ->where('relid', (int)$serviceId)
            ->where('type', 'configoptions')
            ->where('paid', 'Y')
            ->max('date');

        return $date ?: (string)Capsule::table('tblhosting')->where('id', (int)$serviceId)->value('regdate');
    }

    /**
     * How many bought domain slots can be given back right now, per type ['single' => n, 'wildcard' => n].
     *
     * A slot costs nothing at the vendor until a domain is put in it, so an empty slot can be given back at any time,
     * however long ago it was paid for. A slot that holds a domain can only be given back while the vendor would still
     * refund that domain - it refunds a removal within REFUND_DAYS of the domain's own addition date, not of the day
     * the slot was paid for.
     */
    public static function refundableSlots($serviceId)
    {
        $bought = self::boughtSlots($serviceId);
        $since  = date('Y-m-d H:i:s', strtotime('-' . self::REFUND_DAYS . ' days'));
        $result = ['single' => 0, 'wildcard' => 0];

        foreach(['single', 'wildcard'] as $type)
        {
            $domains = AcmeSubscriptionDomain::where('service_id', (int)$serviceId)
                ->where('status', 'added')
                ->where('domain_type', $type === 'wildcard' ? 'wildcard' : 'single')
                ->get(['added_at', 'created_at']);

            $used   = count($domains);
            $recent = 0;
            foreach($domains as $domain)
            {
                $added = (string)($domain->added_at ?: $domain->created_at);
                if($added !== '' && strpos($added, '0000-00-00') !== 0 && $added >= $since)
                {
                    $recent++;
                }
            }
            // the empty slots, plus the ones whose domain the vendor would still refund
            $result[$type] = max(0, $bought[$type] - $used) + $recent;
        }

        return $result;
    }

    /** domains the subscription actually holds right now, per type */
    public static function activeDomains($serviceId)
    {
        $counts = ['single' => 0, 'wildcard' => 0];
        foreach(AcmeSubscriptionDomain::where('service_id', (int)$serviceId)->where('status', 'added')->get(['domain_type']) as $domain)
        {
            $counts[(string)$domain->domain_type === 'wildcard' ? 'wildcard' : 'single']++;
        }

        return $counts;
    }

    /**
     * Domain slots a renewal is charged for, per type: the domains in use beyond what the product already includes.
     * A slot the client bought but never put a domain in is not renewed - the vendor charges per domain, so there is
     * nothing to pay for it - and it does not carry over into the next period (renewalPaid trims it).
     */
    public static function chargeableSlots($serviceId)
    {
        $packageId = (int)Capsule::table('tblhosting')->where('id', (int)$serviceId)->value('packageid');
        $product   = Capsule::table('tblproducts')->where('id', $packageId)->first(['configoption7', 'configoption8']);
        $included  = ['single' => (int)($product->configoption7 ?? 0), 'wildcard' => (int)($product->configoption8 ?? 0)];
        $active    = self::activeDomains($serviceId);

        return [
            'single'   => max(0, $active['single'] - $included['single']),
            'wildcard' => max(0, $active['wildcard'] - $included['wildcard']),
        ];
    }

    /** domain slots the client has paid for, per type (the configurable options of the service) */
    public static function boughtSlots($serviceId)
    {
        $slots = ['single' => 0, 'wildcard' => 0];
        $rows  = Capsule::table('tblhostingconfigoptions')
            ->join('tblproductconfigoptions', 'tblproductconfigoptions.id', '=', 'tblhostingconfigoptions.configid')
            ->where('tblhostingconfigoptions.relid', (int)$serviceId)
            ->get(['tblproductconfigoptions.optionname', 'tblhostingconfigoptions.qty']);

        foreach($rows as $row)
        {
            $name = explode('|', (string)$row->optionname)[0];
            if($name === 'sans' || $name === 'sans_wildcard')
            {
                $slots[$name === 'sans_wildcard' ? 'wildcard' : 'single'] += (int)$row->qty;
            }
        }

        return $slots;
    }

    /**
     * Credits the client for a cancellation: the order invoice when the order is within the refund window, and the
     * domain slot purchases of the last REFUND_DAYS. Renewal invoices are never refunded. Returns the credited amount.
     */
    public static function refundOnCancel($serviceId, $reason = '')
    {
        $since = date('Y-m-d H:i:s', strtotime('-' . self::REFUND_DAYS . ' days'));
        $items = [];

        if(self::orderRefundable($serviceId))
        {
            $items = Capsule::table('tblinvoiceitems')
                ->join('tblinvoices', 'tblinvoices.id', '=', 'tblinvoiceitems.invoiceid')
                ->where('tblinvoiceitems.type', 'Hosting')
                ->where('tblinvoiceitems.relid', (int)$serviceId)
                ->where('tblinvoiceitems.description', 'NOT LIKE', '%Renewal%')
                ->where('tblinvoices.status', 'Paid')
                ->where('tblinvoices.datepaid', '>', $since)
                ->get(['tblinvoiceitems.*'])
                ->all();
        }

        $upgradeIds = Capsule::table('tblupgrades')->where('relid', (int)$serviceId)->where('type', 'configoptions')->pluck('id')->all();
        if($upgradeIds)
        {
            $items = array_merge($items, Capsule::table('tblinvoiceitems')
                ->join('tblinvoices', 'tblinvoices.id', '=', 'tblinvoiceitems.invoiceid')
                ->where('tblinvoiceitems.type', 'Upgrade')
                ->whereIn('tblinvoiceitems.relid', $upgradeIds)
                ->where('tblinvoices.status', 'Paid')
                ->where('tblinvoices.datepaid', '>', $since)
                ->get(['tblinvoiceitems.*'])
                ->all());
        }
        // Domains bought on the module's invoice ("Buy more domains"). These do not follow the invoice date: a slot
        // costs nothing at the vendor until a domain goes into it, so an unused slot is refundable whenever, and a
        // used one only while the vendor would still refund that domain. refundableSlots() counts both; the newest
        // purchases are credited first, up to that count.
        $items = array_merge($items, self::refundableSlotItems($serviceId));

        $byInvoice = [];
        foreach($items as $item)
        {
            $byInvoice[(int)$item->invoiceid][] = $item;
        }

        $credited = 0.0;
        foreach($byInvoice as $invoiceId => $invoiceItems)
        {
            $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
            if(!$invoice || self::alreadyCredited((int)$invoice->userid, $invoiceId) > 0)
            {
                continue;
            }
            $amount = 0.0;
            foreach($invoiceItems as $item)
            {
                $amount += self::amountWithTax($invoice, $item);
            }
            $amount = round($amount, 2);
            if($amount <= 0)
            {
                continue;
            }

            $result = localAPI('AddCredit', [
                'clientid'    => (int)$invoice->userid,
                'description' => self::CREDIT_PREFIX . $invoiceId . ($reason !== '' ? '. Reason: ' . $reason : ''),
                'amount'      => number_format($amount, 2, '.', ''),
            ]);
            if(($result['result'] ?? '') !== 'success')
            {
                \logActivity('TSSGGS: the refund credit for invoice #' . $invoiceId . ' (service #' . (int)$serviceId . ') could not be added: ' . ($result['message'] ?? 'unknown error'));
                continue;
            }
            \logActivity('TSSGGS: refund credit ' . number_format($amount, 2, '.', '') . ' added for invoice #' . $invoiceId . ' (service #' . (int)$serviceId . ').' . ($reason !== '' ? ' Reason: ' . $reason : ''));
            $credited += $amount;
        }

        return round($credited, 2);
    }

    /**
     * The paid "buy more domains" items that are still refundable, newest purchase first, cut off when the refundable
     * slots of that type are used up. An item that covers more slots than are left refundable is credited in part.
     *
     * @return array invoice item rows (the partly refundable one carries a reduced amount)
     */
    protected static function refundableSlotItems($serviceId)
    {
        $left = self::refundableSlots($serviceId);

        // what each purchase bought, from the row the module wrote with the invoice (not from the invoice wording)
        $purchases = [];
        foreach(\TSSGGSModule\App\Models\Request::where('serviceid', (int)$serviceId)->where('name', self::SLOT_PURCHASE)->get() as $row)
        {
            $data      = json_decode((string)$row->request, true) ?: [];
            $invoiceId = (int)($data['invoice'] ?? 0);
            if(!$invoiceId)
            {
                continue;
            }
            $slots = ['single' => 0, 'wildcard' => 0];
            foreach((array)($data['bought'] ?? []) as $configId => $count)
            {
                $name = explode('|', (string)Capsule::table('tblproductconfigoptions')->where('id', (int)$configId)->value('optionname'))[0];
                $slots[$name === 'sans_wildcard' ? 'wildcard' : 'single'] += (int)$count;
            }
            $purchases[$invoiceId] = $slots;
        }
        if(!$purchases)
        {
            return [];
        }

        // newest purchase first: the client gives back what they bought last
        $paid = Capsule::table('tblinvoices')->whereIn('id', array_keys($purchases))->where('status', 'Paid')->orderBy('datepaid', 'desc')->pluck('id')->all();

        $refundable = [];
        foreach($paid as $invoiceId)
        {
            $slots   = $purchases[(int)$invoiceId];
            $total   = $slots['single'] + $slots['wildcard'];
            $covered = min($slots['single'], $left['single']) + min($slots['wildcard'], $left['wildcard']);
            if($total <= 0 || $covered <= 0)
            {
                continue;
            }
            $left['single']   -= min($slots['single'], $left['single']);
            $left['wildcard'] -= min($slots['wildcard'], $left['wildcard']);

            $items = Capsule::table('tblinvoiceitems')->where('invoiceid', (int)$invoiceId)->where('type', self::SLOT_PURCHASE)->get()->all();
            foreach($items as $item)
            {
                if($covered < $total)
                {
                    // only part of this purchase can still be given back
                    $item         = clone $item;
                    $item->amount = round((float)$item->amount / $total * $covered, 2);
                }
                $refundable[] = $item;
            }
        }

        return $refundable;
    }

    protected static function alreadyCredited($clientId, $invoiceId)
    {
        return (float)Capsule::table('tblcredit')
            ->where('clientid', (int)$clientId)
            ->where(function($query) use ($invoiceId) {
                // the number is followed by the end of the text or by ". Reason: ..." (#12 must not match #120)
                foreach([self::CREDIT_PREFIX, self::OLD_CREDIT_PREFIX] as $prefix)
                {
                    $query->orWhere('description', $prefix . $invoiceId)->orWhere('description', 'LIKE', $prefix . $invoiceId . '. %');
                }
            })
            ->sum('amount');
    }

    /** the amount the client paid for an invoice item, tax included */
    protected static function amountWithTax($invoice, $item)
    {
        $amount = (float)$item->amount;
        if(!$item->taxed || !\WHMCS\Config\Setting::getValue('TaxEnabled'))
        {
            return $amount;
        }
        $client = function_exists('getClientsDetails') ? getClientsDetails((int)$invoice->userid) : [];
        if(!empty($client['taxexempt']))
        {
            return $amount;
        }
        // inclusive tax: the item amount already contains it
        if(\WHMCS\Config\Setting::getValue('TaxType') === 'Inclusive')
        {
            return $amount;
        }
        $rate1 = (float)$invoice->taxrate;
        $rate2 = (float)$invoice->taxrate2;
        $tax1  = $amount * $rate1 / 100;
        $tax2  = (\WHMCS\Config\Setting::getValue('TaxL2Compound') ? $amount + $tax1 : $amount) * $rate2 / 100;

        return $amount + $tax1 + $tax2;
    }

    /**
     * Price of one more year of the subscription in the client's currency: the product's one-time (yearly) price and,
     * for ACME, the domain slots the service has (configurable option quantity x price of a slot)
     */
    public static function renewalAmount($serviceId)
    {
        $service = Capsule::table('tblhosting')
            ->join('tblclients', 'tblclients.id', '=', 'tblhosting.userid')
            ->where('tblhosting.id', (int)$serviceId)
            ->first(['tblhosting.packageid', 'tblhosting.amount', 'tblhosting.billingcycle', 'tblclients.currency']);
        if(!$service)
        {
            return 0.0;
        }
        // a service on a recurring cycle keeps its own recurring amount; a one-time one has none (WHMCS puts the price
        // of the last slot upgrade there)
        if($service->billingcycle !== 'One Time')
        {
            return (float)$service->amount;
        }
        $currency = (int)$service->currency;
        $price    = function($type, $relid) use ($currency) {
            $row = Capsule::table('tblpricing')->where('type', $type)->where('relid', (int)$relid)->where('currency', $currency)->first(['monthly', 'annually']);
            // one-time products keep their price in "monthly"; -1 = not offered
            $value = $row ? (float)$row->monthly : 0.0;

            return $value > 0 ? $value : ($row && (float)$row->annually > 0 ? (float)$row->annually : 0.0);
        };

        // only the domains the subscription really holds are renewed: a slot the client bought but never used costs
        // nothing at the vendor and is not carried into the next period
        $amount     = $price('product', $service->packageid);
        $chargeable = self::chargeableSlots($serviceId);
        foreach(Capsule::table('tblhostingconfigoptions')
            ->join('tblproductconfigoptions', 'tblproductconfigoptions.id', '=', 'tblhostingconfigoptions.configid')
            ->where('tblhostingconfigoptions.relid', (int)$serviceId)
            ->where('tblproductconfigoptions.optiontype', 4)
            ->get(['tblhostingconfigoptions.configid', 'tblproductconfigoptions.optionname']) as $option)
        {
            $name = explode('|', (string)$option->optionname)[0];
            $qty  = $name === 'sans_wildcard' ? $chargeable['wildcard'] : ($name === 'sans' ? $chargeable['single'] : 0);
            $sub  = $qty > 0 ? (int)Capsule::table('tblproductconfigoptionssub')->where('configid', (int)$option->configid)->orderBy('sortorder')->value('id') : 0;
            if($sub)
            {
                $amount += $qty * $price('configoptions', $sub);
            }
        }

        return round($amount, 2);
    }

    /**
     * A subscription that ended because its renewal was not paid (or was not renewed): its open renewal invoices are
     * cancelled, so the client is no longer asked to pay for a period that will not come. Only invoices that bill this
     * service alone are touched; an invoice with other items is left as it is and noted in the service's log.
     * The administrator is told in the activity log to cancel an invoice that could not be cancelled.
     *
     * @return int[] the cancelled invoice IDs
     */
    public static function cancelOpenRenewalInvoices($serviceId)
    {
        $cancelled = [];
        $ids = Capsule::table('tblinvoiceitems')
            ->join('tblinvoices', 'tblinvoices.id', '=', 'tblinvoiceitems.invoiceid')
            ->where('tblinvoiceitems.type', 'Hosting')
            ->where('tblinvoiceitems.relid', (int)$serviceId)
            ->whereIn('tblinvoices.status', ['Unpaid', 'Draft'])
            ->distinct()
            ->pluck('tblinvoices.id');
        foreach($ids as $invoiceId)
        {
            $others = Capsule::table('tblinvoiceitems')->where('invoiceid', (int)$invoiceId)
                ->where(function($other) use ($serviceId) {
                    $other->where('type', '!=', 'Hosting')->orWhere('relid', '!=', (int)$serviceId);
                })
                ->whereNotIn('type', ['LateFee', 'GroupDiscount', 'PromoHosting'])
                ->exists();
            if($others)
            {
                CertificateService::event($serviceId, 'info', '[Subscription] Invoice #' . (int)$invoiceId . ' also bills other items: left open, cancel the renewal line by hand');
                continue;
            }
            $error = self::cancelInvoice((int)$invoiceId);
            if($error === '')
            {
                $cancelled[] = (int)$invoiceId;
                CertificateService::event($serviceId, 'info', '[Subscription] Unpaid renewal invoice #' . (int)$invoiceId . ' cancelled');
            }
            else
            {
                // nothing cancelled it: the administrator is told to cancel it in Billing (always logged: it needs an action)
                CertificateService::event($serviceId, 'error', '[Subscription] Renewal invoice #' . (int)$invoiceId . ' could not be cancelled: ' . $error);
                \logActivity(\TSSGGSModule\App\Libs\Support\Edition::name() . ': Unpaid renewal invoice #' . (int)$invoiceId . ' of ended service #' . (int)$serviceId
                    . ' is still open: cancel it in Billing, so the client gets no more reminders (' . $error . ')');
            }
        }

        return $cancelled;
    }

    /**
     * Cancels one invoice the way WHMCS's own "Cancel" does. WHMCS 9 cancels an issued invoice only with a credit note
     * (a "billing adjustment"), which its API can not create (UpdateInvoice answers "A billing adjustment set is
     * required"): its BillingAdjustmentFactory does it, as the admin area does. WHMCS 8: UpdateInvoice.
     *
     * @return string '' when cancelled, else the error
     */
    protected static function cancelInvoice($invoiceId)
    {
        $factory = 'WHMCS\Billing\BillingAdjustmentFactory';
        if(class_exists($factory) && method_exists($factory, 'cancelInvoice') && class_exists('WHMCS\Billing\Invoice'))
        {
            try
            {
                (new $factory())->cancelInvoice(\WHMCS\Billing\Invoice::findOrFail((int)$invoiceId));

                return Capsule::table('tblinvoices')->where('id', (int)$invoiceId)->value('status') === 'Cancelled' ? '' : 'WHMCS did not cancel it';
            }
            catch(\Throwable $e)
            {
                return $e->getMessage();
            }
        }

        $result = localAPI('UpdateInvoice', ['invoiceid' => (int)$invoiceId, 'status' => 'Cancelled']);

        return ($result['result'] ?? '') === 'success' ? '' : (string)($result['message'] ?? 'unknown error');
    }

    /** ACME or Plan + Automate product (billed as a one-time product with the module's own renewal invoice) */
    public static function isSubscriptionProduct($whmcsProductId)
    {
        return AcmeHelpers::isAcmeWhmcsProduct($whmcsProductId) || AisHelpers::isAisWhmcsProduct($whmcsProductId);
    }

    /** the gateway product of a subscription product */
    public static function isSubscriptionRemote($remoteProduct)
    {
        return $remoteProduct && in_array(strtolower((string)$remoteProduct->category), SSLTrustCenterApi::SUBSCRIPTION_CATEGORIES, true);
    }

    /**
     * Nothing is bought at the vendor when the client pays for more domain slots: the vendor charges per domain the
     * moment it is added to the subscription (POST /certificates/caas/{id}/domains), and the client area lets the
     * client add only as many as the paid configurable options allow. The slots are the client-facing quota, the
     * vendor charge follows the domain.
     *
     * (An earlier version called the gateway's "add-san" here, which exists for TLS certificates only - a subscription
     * answers 404 - so the call never did anything but log an error.)
     */

    /** Settings > SSL > Subscriptions: domain slots bought during the period are charged for the days left ("prorated") or at the yearly price ("full") */
    const SLOT_PRICING_PRORATED = 'prorated';
    const SLOT_PRICING_FULL     = 'full';

    public static function slotPricing()
    {
        $settings = (new \TSSGGSModule\App\Repositories\Whmcs\AddonModuleRepository())->getModuleConfiguration()['sslSettings'] ?? [];

        return ($settings['subscriptionSlotPricing'] ?? self::SLOT_PRICING_PRORATED) === self::SLOT_PRICING_FULL ? self::SLOT_PRICING_FULL : self::SLOT_PRICING_PRORATED;
    }

    /** yearly price of one slot of a quantity option (one-time products keep it in "monthly") in a currency */
    protected static function slotPrice($configId, $currencyId)
    {
        $sub = (int)Capsule::table('tblproductconfigoptionssub')->where('configid', (int)$configId)->orderBy('sortorder')->value('id');
        $row = $sub ? Capsule::table('tblpricing')->where('type', 'configoptions')->where('relid', $sub)->where('currency', (int)$currencyId)->first(['monthly', 'annually']) : null;
        if(!$row)
        {
            return 0.0;
        }

        return (float)$row->monthly > 0 ? (float)$row->monthly : max(0.0, (float)$row->annually);
    }

    /** the subscription's next renewal date (ACME or Plan + Automate), '' when it is not known */
    protected static function renewalDate($serviceId)
    {
        $row = AcmeSubscription::getByServiceId($serviceId) ?: AisSubscription::getByServiceId($serviceId);

        return $row && $row->renewal_date ? date('Y-m-d', strtotime((string)$row->renewal_date)) : '';
    }

    /** name of the Requests row that keeps a purchase of domains until its invoice is paid */
    const SLOT_PURCHASE = 'slotPurchase';

    /** a purchase of domains of the service waits for its payment */
    public static function pendingSlotPurchase($serviceId)
    {
        foreach(\TSSGGSModule\App\Models\Request::where('serviceid', (int)$serviceId)->where('name', self::SLOT_PURCHASE)->where('status', 'pending')->get() as $row)
        {
            $data   = json_decode((string)$row->request, true) ?: [];
            $status = (string)Capsule::table('tblinvoices')->where('id', (int)($data['invoice'] ?? 0))->value('status');
            if(in_array($status, ['Unpaid', 'Payment Pending', 'Draft'], true))
            {
                return true;
            }
        }

        return false;
    }

    /**
     * Price of domain slots for the rest of the current period: the yearly slot price x number, for the days left until
     * $periodEnd ("prorated", Settings > SSL) or the whole year ("full")
     */
    public static function slotPurchaseAmount($serviceId, $configId, $count, $periodEnd = '')
    {
        $amount = max(0, (int)$count) * self::slotPrice((int)$configId, self::clientCurrency($serviceId));
        if(self::slotPricing() === self::SLOT_PRICING_PRORATED)
        {
            $days   = $periodEnd !== '' ? (int)ceil((strtotime($periodEnd) - strtotime(date('Y-m-d'))) / 86400) : 365;
            $amount = $amount / 365 * max(1, $days);
        }

        return round($amount, 2);
    }

    protected static function clientCurrency($serviceId)
    {
        return (int)Capsule::table('tblhosting')->join('tblclients', 'tblclients.id', '=', 'tblhosting.userid')->where('tblhosting.id', (int)$serviceId)->value('tblclients.currency');
    }

    /**
     * The current period of the subscription: ['end' => its last day (the renewal date), 'nextInvoiced' => the coming
     * period is already invoiced]. The coming period is invoiced from the moment the renewal invoice is issued (paid or
     * not); once it is paid the subscription's renewal date has moved a year on, so the current period ends a year earlier.
     */
    public static function currentPeriod($serviceId)
    {
        $renewal = self::renewalDate((int)$serviceId);
        if($renewal === '')
        {
            return ['end' => '', 'nextInvoiced' => false];
        }
        $today        = date('Y-m-d');
        $previousEnd  = date('Y-m-d', strtotime('-12 months', strtotime($renewal)));
        if($previousEnd > $today)
        {
            // the renewal invoice was paid (renewalPaid): the current period still runs until the old renewal date
            return ['end' => $previousEnd, 'nextInvoiced' => true];
        }
        $issued = Capsule::table('tblinvoiceitems')
            ->join('tblinvoices', 'tblinvoices.id', '=', 'tblinvoiceitems.invoiceid')
            ->where('tblinvoiceitems.type', 'Hosting')
            ->where('tblinvoiceitems.relid', (int)$serviceId)
            ->where('tblinvoiceitems.description', 'LIKE', '%' . AcmeHelpers::RENEWAL_LABEL)
            ->whereIn('tblinvoices.status', ['Unpaid', 'Payment Pending', 'Paid'])
            ->where('tblinvoices.duedate', '>=', date('Y-m-d', strtotime('-1 day', strtotime($renewal))))
            ->exists();

        return ['end' => $renewal, 'nextInvoiced' => $issued];
    }

    /**
     * Invoice for domain slots the client buys ([config option id => number]); the slots are added when it is paid
     * (applySlotPurchase). A purchase that costs nothing is added at once. Returns the invoice ID (0: added at once).
     */
    public static function createSlotPurchaseInvoice($serviceId, array $bought)
    {
        $service = Capsule::table('tblhosting')->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->where('tblhosting.id', (int)$serviceId)->first(['tblhosting.userid', 'tblhosting.domain', 'tblhosting.paymentmethod', 'tblproducts.name', 'tblproducts.tax']);
        // the rest of the current period, and - when the renewal invoice of the coming period is already issued (paid or
        // not) - the coming year too, as it does not include these domains
        $period   = self::currentPeriod((int)$serviceId);
        $post     = ['userid' => (int)$service->userid, 'sendinvoice' => true, 'date' => date('Y-m-d'), 'duedate' => date('Y-m-d'), 'paymentmethod' => (string)$service->paymentmethod];
        $total    = 0.0;
        $n        = 0;
        $currency = self::clientCurrency($serviceId);
        $prefix   = $service->name . ($service->domain ? ' - ' . $service->domain : '') . ': ';
        foreach($bought as $configId => $count)
        {
            $name   = explode('|', (string)Capsule::table('tblproductconfigoptions')->where('id', (int)$configId)->value('optionname'));
            $label  = (int)$count . ' x ' . trim(end($name));
            $amount = self::slotPurchaseAmount($serviceId, $configId, $count, $period['end']);
            $n++;
            $post['itemdescription' . $n] = $prefix . $label . ($period['end'] !== '' ? ' (until ' . $period['end'] . ')' : '');
            $post['itemamount' . $n]      = $amount;
            $post['itemtaxed' . $n]       = (int)$service->tax;
            $total += $amount;

            if($period['nextInvoiced'])
            {
                $year = round((int)$count * self::slotPrice((int)$configId, $currency), 2);
                $n++;
                $post['itemdescription' . $n] = $prefix . $label . ' (' . $period['end'] . ' - ' . date('Y-m-d', strtotime('+12 months', strtotime($period['end']))) . ', next year)';
                $post['itemamount' . $n]      = $year;
                $post['itemtaxed' . $n]       = (int)$service->tax;
                $total += $year;
            }
        }

        if($total <= 0)
        {
            self::addSlots($serviceId, $bought);

            return 0;
        }
        $result = localAPI('CreateInvoice', $post);
        if(($result['result'] ?? '') !== 'success' || empty($result['invoiceid']))
        {
            throw new \Exception('The invoice could not be created: ' . ($result['message'] ?? 'unknown error'));
        }
        $invoiceId = (int)$result['invoiceid'];
        // the lines belong to the service (reports, refunds), not to a WHMCS upgrade order
        Capsule::table('tblinvoiceitems')->where('invoiceid', $invoiceId)->update(['type' => self::SLOT_PURCHASE, 'relid' => (int)$serviceId]);
        \TSSGGSModule\App\Models\Request::insert([
            'serviceid'  => (int)$serviceId,
            'name'       => self::SLOT_PURCHASE,
            'request'    => json_encode(['invoice' => $invoiceId, 'bought' => $bought, 'pricing' => self::slotPricing()]),
            'status'     => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        CertificateService::event($serviceId, 'info', '[Subscription] Invoice #' . $invoiceId . ' for additional domains: ' . number_format($total, 2, '.', '') . ' (' . self::slotPricing() . ')');

        return $invoiceId;
    }

    /** InvoicePaid: the domain slots of a paid purchase are added (once) */
    public static function applySlotPurchase($invoiceId)
    {
        $applied = 0;
        foreach(\TSSGGSModule\App\Models\Request::where('name', self::SLOT_PURCHASE)->where('status', 'pending')->get() as $row)
        {
            $data = json_decode((string)$row->request, true) ?: [];
            if((int)($data['invoice'] ?? 0) !== (int)$invoiceId)
            {
                continue;
            }
            \TSSGGSModule\App\Models\Request::where('id', (int)$row->id)->update(['status' => 'paid', 'updated_at' => date('Y-m-d H:i:s')]);
            self::addSlots((int)$row->serviceid, (array)($data['bought'] ?? []));
            $applied++;
        }

        return $applied;
    }

    /**
     * Adds bought domain slots to the service (configurable option quantity). Nothing is ordered at the vendor here:
     * it charges per domain when the client adds one to the subscription.
     */
    protected static function addSlots($serviceId, array $bought)
    {
        $added = ['single' => 0, 'wildcard' => 0];
        foreach($bought as $configId => $count)
        {
            $exists = Capsule::table('tblhostingconfigoptions')->where('relid', (int)$serviceId)->where('configid', (int)$configId)->exists();
            if($exists)
            {
                Capsule::table('tblhostingconfigoptions')->where('relid', (int)$serviceId)->where('configid', (int)$configId)->increment('qty', (int)$count);
            }
            else
            {
                $sub = (int)Capsule::table('tblproductconfigoptionssub')->where('configid', (int)$configId)->orderBy('sortorder')->value('id');
                Capsule::table('tblhostingconfigoptions')->insert(['relid' => (int)$serviceId, 'configid' => (int)$configId, 'optionid' => $sub, 'qty' => (int)$count]);
            }
            $type = explode('|', (string)Capsule::table('tblproductconfigoptions')->where('id', (int)$configId)->value('optionname'))[0];
            $added[$type === 'sans_wildcard' ? 'wildcard' : 'single'] += (int)$count;
        }
        CertificateService::event($serviceId, 'success', '[Subscription] Domain slots added: ' . $added['single'] . ' single, ' . $added['wildcard'] . ' wildcard (the vendor charges when a domain is added to the subscription)');
    }

    /**
     * A renewal invoice was paid: the service carries on with the same subscription (nothing is ordered again); its
     * renewal and due date move one year on. Done once per renewal (the invoice must belong to the coming renewal).
     */
    /** lock of a subscription's renewal: its payment and the cron that ends it unpaid never run at the same time */
    public static function lockName($serviceId)
    {
        return \TSSGGSModule\App\Libs\Support\DbLock::name('tssggs_subscription_' . (int)$serviceId);
    }

    public static function renewalPaid($serviceId, $invoiceId)
    {
        $lock   = self::lockName($serviceId);
        $locked = (int)(Capsule::selectOne('SELECT GET_LOCK(?, 30) AS l', [$lock])->l ?? 0) === 1;
        try
        {
            return self::renewalPaidLocked($serviceId, $invoiceId);
        }
        finally
        {
            if($locked)
            {
                Capsule::select('SELECT RELEASE_LOCK(?)', [$lock]);
            }
        }
    }

    protected static function renewalPaidLocked($serviceId, $invoiceId)
    {
        $invoice = Capsule::table('tblinvoices')->where('id', (int)$invoiceId)->first(['date', 'duedate']);
        foreach([AcmeSubscription::class, AisSubscription::class] as $model)
        {
            $subscription = $model::getByServiceId($serviceId);
            if(!$subscription || !$subscription->renewal_date || !$invoice)
            {
                continue;
            }
            // ended as unpaid just before this payment came in: the administrator decides (refund or a new order)
            if((string)$subscription->status === 'cancelled')
            {
                CertificateService::event($serviceId, 'error', '[Subscription] Renewal invoice #' . (int)$invoiceId . ' was paid, but the subscription had already ended as unpaid - refund the payment or order a new subscription');
                \TSSGGSModule\App\Libs\Support\GeneralSettings::activity('Subscription of service #' . (int)$serviceId . ': renewal invoice #' . (int)$invoiceId . ' paid after the subscription ended as unpaid - refund it or order a new subscription');

                return false;
            }
            $renewal = date('Y-m-d', strtotime((string)$subscription->renewal_date));
            // the invoice of this renewal was created within its lead (at most 30 days before it); an invoice of an
            // earlier period, paid late, does not move the renewal on
            if(substr((string)$invoice->date, 0, 10) < RenewalPolicy::earliestInvoiceDate($renewal))
            {
                return false;
            }
            $next = date('Y-m-d', strtotime('+12 months', strtotime($renewal)));
            $subscription->renewal_date = $next;
            $subscription->period_end   = $next;
            $subscription->save();
            Capsule::table('tblhosting')->where('id', (int)$serviceId)->update(['nextduedate' => $next, 'nextinvoicedate' => $next]);
            self::trimUnusedSlots($serviceId);
            CertificateService::event($serviceId, 'success', '[Subscription] Renewal invoice #' . (int)$invoiceId . ' paid: renewed until ' . $next);

            return true;
        }

        return false;
    }

    /**
     * A renewal only renews the domains in use: slots the client bought but never put a domain in are not carried
     * into the new period (they were not charged for either), so the service keeps exactly the slots it uses.
     */
    protected static function trimUnusedSlots($serviceId)
    {
        $chargeable = self::chargeableSlots($serviceId);
        $trimmed    = [];
        foreach(Capsule::table('tblhostingconfigoptions')
            ->join('tblproductconfigoptions', 'tblproductconfigoptions.id', '=', 'tblhostingconfigoptions.configid')
            ->where('tblhostingconfigoptions.relid', (int)$serviceId)
            ->get(['tblhostingconfigoptions.configid', 'tblhostingconfigoptions.qty', 'tblproductconfigoptions.optionname']) as $option)
        {
            $name = explode('|', (string)$option->optionname)[0];
            if($name !== 'sans' && $name !== 'sans_wildcard')
            {
                continue;
            }
            $keep = $name === 'sans_wildcard' ? $chargeable['wildcard'] : $chargeable['single'];
            if((int)$option->qty > $keep)
            {
                Capsule::table('tblhostingconfigoptions')->where('relid', (int)$serviceId)->where('configid', (int)$option->configid)->update(['qty' => $keep]);
                $trimmed[] = ((int)$option->qty - $keep) . ' ' . ($name === 'sans_wildcard' ? 'wildcard' : 'single');
            }
        }
        if($trimmed)
        {
            CertificateService::event($serviceId, 'info', '[Subscription] Unused domain slots are not renewed: ' . implode(', ', $trimmed) . ' removed from the service');
        }
    }

    /** credit description of the next-year part of domain purchases of a renewal that was not paid */
    const NEXT_YEAR_CREDIT_PREFIX = 'Subscription refund (next year domains) for invoice #';

    /**
     * The subscription ends unrenewed (its renewal invoice was not paid): the "next year" lines of paid domain purchases
     * for the period starting on $renewalDate are credited back to the client. Each invoice once. Returns the amount.
     */
    public static function refundNextYearSlots($serviceId, $renewalDate)
    {
        $items = Capsule::table('tblinvoiceitems')
            ->join('tblinvoices', 'tblinvoices.id', '=', 'tblinvoiceitems.invoiceid')
            ->where('tblinvoiceitems.type', self::SLOT_PURCHASE)
            ->where('tblinvoiceitems.relid', (int)$serviceId)
            ->where('tblinvoiceitems.description', 'LIKE', '%(' . $renewalDate . ' - %next year)')
            ->where('tblinvoices.status', 'Paid')
            ->get(['tblinvoiceitems.*', 'tblinvoices.userid', 'tblinvoices.taxrate', 'tblinvoices.taxrate2']);

        $byInvoice = [];
        foreach($items as $item)
        {
            $byInvoice[(int)$item->invoiceid][] = $item;
        }
        $credited = 0.0;
        foreach($byInvoice as $invoiceId => $invoiceItems)
        {
            $clientId = (int)$invoiceItems[0]->userid;
            $exists   = Capsule::table('tblcredit')->where('clientid', $clientId)->where('description', self::NEXT_YEAR_CREDIT_PREFIX . $invoiceId)->exists();
            if($exists)
            {
                continue;
            }
            $amount = 0.0;
            foreach($invoiceItems as $item)
            {
                $amount += self::amountWithTax($item, $item);
            }
            $amount = round($amount, 2);
            if($amount <= 0)
            {
                continue;
            }
            $result = localAPI('AddCredit', ['clientid' => $clientId, 'description' => self::NEXT_YEAR_CREDIT_PREFIX . $invoiceId, 'amount' => number_format($amount, 2, '.', '')]);
            if(($result['result'] ?? '') !== 'success')
            {
                CertificateService::event($serviceId, 'error', '[Subscription] The next-year domains of invoice #' . $invoiceId . ' could not be credited: ' . ($result['message'] ?? 'unknown error'));
                continue;
            }
            CertificateService::event($serviceId, 'info', '[Subscription] Renewal not paid: next-year domains of invoice #' . $invoiceId . ' credited (' . number_format($amount, 2, '.', '') . ')');
            $credited += $amount;
        }

        return round($credited, 2);
    }
}
