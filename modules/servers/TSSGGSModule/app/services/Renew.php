<?php

namespace TSSGGSModule\Server\app\services;

use TSSGGSModule\Server\app\models\whmcs\Service;
use TSSGGSModule\Server\app\models\whmcs\SSL;
use TSSGGSModule\App\Libs\AutoInstall\AutoInstallHelpers;
use TSSGGSModule\App\Libs\Certificates\CertificateService;
use TSSGGSModule\App\Libs\Certificates\UnconfirmedOrderException;
use TSSGGSModule\App\Libs\Gateway\GatewayException;
use TSSGGSModule\App\Libs\Billing\RenewalGuard;
use TSSGGSModule\App\Libs\Billing\RenewalPolicy;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use TSSGGSModule\App\Models\Request;
use TSSGGSModule\App\Repositories\Whmcs\AddonModuleRepository;
use TSSGGSModule\App\Repositories\Whmcs\ProductRepository;
use TSSGGSModule\App\Models\Whmcs\InvoiceItem;
use WHMCS\Database\Capsule;

class Renew
{
    /**
     * WHMCS shows what is returned here: anything but "success" is a failed module action, so a vendor error is
     * returned (and logged) instead of leaving the service looking renewed
     */
    public function run($params)
    {
        try
        {
            return $this->renew($params);
        }
        catch(\Throwable $e)
        {
            \logActivity('TSSGGS: Renewal of service #' . (int)$params['serviceid'] . ' failed: ' . $e->getMessage());

            return 'Renewal failed: ' . $e->getMessage();
        }
    }

    protected function renew($params)
    {
        $serviceId = $params['serviceid'];

        $service = Service::find($serviceId);
        // subscriptions are renewed by the vendor (SubscriptionRenewals bills them): nothing to order
        if($service && \TSSGGSModule\App\Libs\Subscriptions\SubscriptionBilling::isSubscriptionProduct($service->packageid)) {
            return 'success';
        }

        // one renewal at a time per service, under the lock its order placement holds too (SSLStepThree): two runs at
        // once (a payment reported twice, an admin's click during the payment) would each buy a certificate. The second
        // is refused, not queued behind the first: it would buy the second certificate a moment later
        $lock = \TSSGGSModule\App\Libs\Support\DbLock::name('tssggs_service_' . (int)$serviceId);
        if((int)(Capsule::selectOne('SELECT GET_LOCK(?, 0) AS l', [$lock])->l ?? 0) !== 1)
        {
            throw new \Exception('another request for this service is running, so this renewal was not started. Check whether the service is already renewed before you retry it');
        }
        try
        {
            RenewalGuard::check((int)$serviceId);

            return $this->renewLocked($params, $service);
        }
        finally
        {
            Capsule::select('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    protected function renewLocked($params, $service)
    {
        $serviceId = $params['serviceid'];

        // S/MIME: a renewal is a new certificate order - the service goes back to Awaiting Configuration and the client
        // gets the configuration link (the current certificate stays valid until it expires)
        $gatewayType = $service ? \TSSGGSModule\App\Libs\ProductLines\GatewayOrderService::typeOfProduct($service->packageid) : null;
        if($gatewayType) {
            // "ordered": placed with the previous details; "form": the client gets the order details e-mail
            $renewal = $gatewayType::renewal($serviceId);
            if(in_array($renewal, ['ordered', 'form'], true)) {
                RenewalGuard::remember((int)$serviceId, (int)$serviceId);
            } elseif($renewal === 'extended') {
                // CodeGuard: nothing is ordered, the paid period moved on by the licence's term (monthly or yearly)
                RenewalGuard::remember((int)$serviceId, (int)$serviceId, (int)($gatewayType::stored($serviceId)['term'] ?? 12) ?: 12);
            }
            if($renewal === 'form') {
                $sslOrder = SSL::getByServiceId($serviceId);
                \TSSGGSModule\App\Helpers\EmailTemplates::sendEmail($gatewayType::configurationTemplate(), $serviceId, [
                    'ssl_configuration_link' => (new \TSSGGSModule\Server\app\repository\whmcs\Config())->getConfigureSSLUrl($sslOrder ? $sslOrder->id : 0, $serviceId),
                ]);
            }

            return 'success';
        }

        $addonConfig   = (new AddonModuleRepository())->getModuleConfiguration();
        $rate          = $addonConfig['financeSettings']['rate'] ?: 1;
        $configProduct = (new ProductRepository())->getProductConfiguration($params['pid']);
        $api           = SSLTrustCenterApi::forVendor($configProduct['provider'], $configProduct['category']);

        // two independent choices (App\Libs\Billing\RenewalPolicy): which WHMCS service carries the renewal, and whether it is
        // ordered with the previous details at once or the client submits them again
        $serviceId   = (int)$serviceId;
        // the certificate service of a product addon is billed on the addon: its renewal always stays on it
        $sameService = RenewalPolicy::sameService() || \TSSGGSModule\App\Libs\Certificates\AddonCertificates::isCertificateService($serviceId);
        $target      = $sameService ? $serviceId : $this->renewalService($params);
        $amount      = $sameService ? (float)$params['model']->amount : (float)Service::where('id', $target)->value('amount');

        if(RenewalPolicy::reuseDetails())
        {
            try
            {
                // the "Certificate Autorenewed" e-mail (or AutoInstall's "Renewal Started") goes out from there
                $this->orderRenewal($api, $serviceId, $target, $amount, $rate);
                RenewalGuard::remember($serviceId, $target);
                $this->retire($serviceId, $target);

                return 'success';
            }
            catch(UnconfirmedOrderException $e)
            {
                // the renewal may be placed (no answer): the client must not be asked for new details, the status sync
                // looks for the order; the renewal is reported as failed so it is not taken as done
                throw $e;
            }
            catch(\Throwable $e)
            {
                // the vendor refused the previous details (a reused key, an organisation to validate again ...):
                // the renewal is paid, so the client is asked for new details instead of the renewal failing
                CertificateService::event($serviceId, 'error', '[Renewal] Not accepted with the previous details, the client is asked for new ones: ' . $e->getMessage());
            }
        }

        $this->askForDetails($serviceId, $target);
        $this->retire($serviceId, $target);

        return 'success';
    }

    /**
     * Renewal on a new order: the new WHMCS service that carries it (set up at once, waiting for its certificate).
     * WHMCS sends nothing here - the client gets the module's own e-mail.
     */
    protected function renewalService($params): int
    {
        $result = localAPI('AddOrder', [
            'clientid'      => $params['userid'],
            'pid'           => [$params['pid']],
            'qty'           => [1],
            'billingcycle'  => [$params['model']->billingcycle],
            'configoptions' => [base64_encode(serialize($params['configoptions']))],
            'paymentmethod' => $params['model']->paymentmethod,
            'noinvoice'     => true,
            'noemail'       => true,
        ]);
        if(($result['result'] ?? '') !== 'success')
        {
            throw new \Exception('The renewal order could not be created: ' . ($result['message'] ?? 'unknown error'));
        }

        localAPI('AcceptOrder', ['orderid' => $result['orderid'], 'autosetup' => true, 'sendemail' => false]);

        $ids = array_filter(explode(',', (string)($result['serviceids'] ?? '')));
        $id  = (int)reset($ids);
        if(!$id)
        {
            throw new \Exception('The renewal order could not be created. Please check logs.');
        }
        // WHMCS gives a new service today's due date, which would bill the renewal just paid a second time: it carries
        // the paid period instead - the renewed service's due date, which WHMCS moved on by a cycle on payment (the
        // certificates sync later puts it on the new order's end)
        $paidUntil = (string)Service::where('id', (int)$params['serviceid'])->value('nextduedate');
        Service::where('id', $id)->update(['domain' => $params['domain']]
            + ($paidUntil > date('Y-m-d') ? ['nextduedate' => $paidUntil, 'nextinvoicedate' => $paidUntil] : []));

        return $id;
    }

    /**
     * The renewal waits for the client's details: the service that carries it goes back to Awaiting Configuration
     * (the renewing service keeps its current certificate, downloadable until it expires), remembers which order it
     * renews - so the order the client submits is placed as that order's renewal and its days are carried over -
     * and the client gets the "Renewal Details Required" e-mail.
     */
    protected function askForDetails(int $serviceId, int $target): void
    {
        // the renewal certificate is bought now (its token is shown on the configuration page); refused by the gateway,
        // nothing changes and the renewal reports the error
        $this->buyIncomplete($serviceId, $target);

        $sslOrder  = SSL::getByServiceId($serviceId);
        $priorItem = $sslOrder ? (string)$sslOrder->remoteid : '';
        $priorEnd  = (string)(CertificateService::stored($serviceId)['orderFiles']['validity']['end'] ?? '');

        if($serviceId === $target)
        {
            CertificateService::keepPreviousCertificate($serviceId);
            SSL::where('serviceid', $serviceId)->update(['status' => 'Awaiting Configuration', 'remoteid' => '']);
        }
        RenewalPolicy::awaitDetails($target, $serviceId, $priorItem, $priorEnd);
        RenewalGuard::remember($serviceId, $target);

        $targetOrder = SSL::getByServiceId($target);
        \TSSGGSModule\App\Helpers\EmailTemplates::sendEmail(\TSSGGSModule\App\Helpers\EmailTemplates::RENEWAL_DETAILS_TEMPLATE, $target, [
            'ssl_configuration_link' => (new \TSSGGSModule\Server\app\repository\whmcs\Config())->getConfigureSSLUrl($targetOrder ? $targetOrder->id : 0, $target),
        ]);
        CertificateService::event($target, 'info', '[Renewal] Paid: waiting for the client to submit the renewal details');
    }

    /**
     * The incomplete order that carries the renewal (IncompleteOrder), bought now unless the service has one waiting
     * (a renewal service gets its own when WHMCS sets it up). Null for the products bought without a token.
     */
    protected function buyIncomplete(int $serviceId, int $target)
    {
        $service = Service::find($target);
        if(!$service || !\TSSGGSModule\App\Libs\Certificates\IncompleteOrder::appliesTo($service->packageid))
        {
            return null;
        }

        return \TSSGGSModule\App\Libs\Certificates\IncompleteOrder::ensure($target, $service->packageid, $service->billingcycle,
            \TSSGGSModule\App\Libs\Billing\SanUpgrade::currentQuantities($serviceId), $serviceId === $target ? 'renewOrder' : 'addOrder');
    }

    /**
     * Renewal on a new order: the renewed service is billed no more - the new one carries the next renewals. It stays
     * open, its certificate downloadable, until its order ends; the renewal cron then marks it Completed.
     */
    protected function retire(int $serviceId, int $target): void
    {
        if($serviceId === $target)
        {
            return;
        }
        Service::where('id', $serviceId)->update(['billingcycle' => 'One Time']);
        \TSSGGSModule\App\Models\Request::updateOrInsert(
            ['serviceid' => $serviceId, 'name' => 'renewedTo'],
            ['request' => (string)$target, 'status' => 'renewed', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]
        );
        CertificateService::event($serviceId, 'info', '[Renewal] Renewed as service #' . $target . ': this service is billed no more and closes when its order ends');
        CertificateService::event($target, 'info', '[Renewal] Renewal of service #' . $serviceId);
    }

    /**
     * Orders the renewal of $serviceId's certificate at the vendor for $targetServiceId (the same service, or the new
     * service of a "renew via a new order" renewal) and stores it. Returns the new certificate (item) ID.
     */
    protected function orderRenewal($api, $serviceId, $targetServiceId, $amount, $rate)
    {
        $sslOrder = SSL::getByServiceId($serviceId);
        if(!$sslOrder || !$sslOrder->remoteid)
        {
            throw new \Exception('The service has no certificate order to renew');
        }
        $request      = $api->getOrder($sslOrder->remoteid, $serviceId);
        $requestRenew = $request['orderData'];

        // days left on the current certificate (its end date is in the stored certificate, the gateway order answer has none)
        $now  = time();
        $end  = strtotime((string)(CertificateService::stored($serviceId)['orderFiles']['validity']['end'] ?? '')) ?: $now;
        $days = round(($end - $now) / (60 * 60 * 24));

        // FLEX products: the provider charges the renewal by its main domain - it must match what the client pays for
        // (refused: the caller asks the client for new details instead)
        \TSSGGSModule\App\Libs\Certificates\MainDomain::assertCommonName((int)$serviceId, (string)($requestRenew['common_name']['name'] ?? ''));

        // a discontinued product with a replacement (M-06): the renewal is ordered as the replacement
        $replacement = \TSSGGSModule\App\Libs\Products\ProductReplacement::remoteId((int)Service::where('id', $targetServiceId)->value('packageid'));
        $replaced    = null;
        if($replacement !== null && (string)($requestRenew['product']['id'] ?? '') !== $replacement)
        {
            $replaced                     = (string)($requestRenew['product']['id'] ?? '');
            $requestRenew['product']['id'] = $replacement;
        }

        $requestRenew['renewal']['prior_certificate_id'] = $sslOrder->remoteid;
        $requestRenew['renewal']['remaining_days'] = CertificateService::renewalDays($serviceId, $days > 0 ? $days + 1 : 0);

        // a certificate bought at payment (IncompleteOrder): the renewal buys it first, the previous details and the
        // renewal complete it
        $incomplete = $this->buyIncomplete($serviceId, $targetServiceId);
        $place      = function(array $request) use ($api, $targetServiceId, $incomplete) {
            return $incomplete
                ? $api->completeOrder($incomplete['token'], $request, $targetServiceId)
                : $api->renewOrder($targetServiceId, $request);
        };

        try
        {
            $newOrder = $place($requestRenew);
        }
        catch(\Throwable $e)
        {
            // only a refusal the gateway answered with: without an answer the renewal may be placed already (M-30), and an
            // error of the module itself is no refusal
            if(!$e instanceof GatewayException || $e instanceof UnconfirmedOrderException)
            {
                throw $e;
            }
            // the vendor renews an order only inside its renewal window ("This order is not up for renewal" - a renewal
            // paid long before the end): the paid renewal is then ordered as a new certificate with the same details;
            // only the carried-over days are lost. When that is refused too, the caller asks the client for new details.
            unset($requestRenew['renewal']);
            $newOrder = $place($requestRenew);
            CertificateService::event($serviceId, 'info', '[Renewal] The vendor did not take it as a renewal of the previous order (' . $e->getMessage() . '): ordered as a new certificate with the same details');
        }
        // from here the order exists at the vendor: what follows is stored on a best effort, a failure never reports the
        // renewal as failed (a second attempt would order a second certificate) - the certificates sync fills in the rest
        $newItemId   = SSLTrustCenterApi::getItemId($newOrder, $incomplete ? $incomplete['item_id'] : null);
        $sameService = (int)$serviceId === (int)$targetServiceId;
        SSL::where('serviceid', $targetServiceId)->update($sameService ? ['remoteid' => $newItemId] : [
            'remoteid'       => $newItemId,
            'completiondate' => date('Y-m-d H:i:s'),
            'status'         => 'Configuration Submitted',
        ]);

        try
        {
            if($replaced !== null)
            {
                \TSSGGSModule\App\Libs\Products\ProductReplacement::logOrdered((int)$targetServiceId, $replaced, $replacement);
            }
            if($incomplete)
            {
                \TSSGGSModule\App\Libs\Certificates\IncompleteOrder::markCompleted($targetServiceId);
            }
            if($sameService)
            {
                // keep the issued certificate: it stays valid (and downloadable) while the renewal waits for validation
                CertificateService::keepPreviousCertificate($serviceId);
            }
            $item     = InvoiceItem::where('relid', $targetServiceId)->where('type', 'Hosting')->orderBy('id', 'desc')->first();
            // what the order cost, VAT included (VendorCost)
            $apiPrice = \TSSGGSModule\App\Libs\Billing\VendorCost::orderCost($newOrder, $targetServiceId);
            $invoice  = !empty($item->invoiceid) ? $item->invoiceid : 0;
            // a product addon's certificate: the renewal was paid on the addon's invoice, at the addon's price
            $addonBilling = \TSSGGSModule\App\Libs\Certificates\AddonCertificates::billing((int)$targetServiceId);
            if($addonBilling)
            {
                $amount  = $addonBilling['amount'];
                $invoice = $addonBilling['invoiceid'] ?: $invoice;
            }

            // this renewal's row only: the rows of earlier renewals keep their own invoice and prices
            Request::where('id', (int)Request::where('serviceid', $targetServiceId)->where('name', 'renewOrder')->max('id'))->update([
                'invoiceid'   => $invoice,
                'api_price'   => $apiPrice,
                'whmcs_price' => $amount,
                'rate'        => $rate,
                'diff_price'  => $amount - $apiPrice,
                'status'      => 'pending',
            ]);

            $orderData  = $api->getOrder($newItemId, $targetServiceId);
            $orderFiles = [];
            try
            {
                $orderFiles = $api->getCertificateFiles($newItemId);
            }
            catch(\Throwable $exception)
            {
                // not issued yet
            }

            // (insert() ignores the where() conditions: the row needs its own serviceid and name)
            Request::where('serviceid', $targetServiceId)->where('name', 'certificate')->delete();
            Request::insert([
                'serviceid'  => $targetServiceId,
                'name'       => 'certificate',
                'request'    => \encrypt(json_encode(['orderData' => $orderData, 'orderFiles' => $orderFiles])),
                'status'     => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        catch(\Throwable $exception)
        {
            \logActivity('TSSGGS: Renewal of service #' . (int)$serviceId . ' was ordered (certificate ' . $newItemId . '), its details will be read by the next certificates sync: ' . $exception->getMessage());
        }

        // OV / EV: the certificate authority may confirm the organization again
        try
        {
            \TSSGGSModule\App\Libs\Certificates\OrganizationValidation::notify((int)$targetServiceId, $newItemId, true);
        }
        catch(\Throwable $exception)
        {
            // only the notice is missing
        }

        // AutoInstall: install the renewed certificate (same CSR / private key) + "Renewal Started"; otherwise "Autorenewed" email
        try
        {
            AutoInstallHelpers::afterRenewal($serviceId, $targetServiceId, $newItemId);
        }
        catch(\Throwable $exception)
        {
            // the renewal itself is done
        }

        return $newItemId;
    }

}
