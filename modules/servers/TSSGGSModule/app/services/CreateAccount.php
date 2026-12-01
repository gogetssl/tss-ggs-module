<?php

namespace TSSGGSModule\Server\app\services;

use TSSGGSModule\Server\app\models\whmcs\SSL;
use TSSGGSModule\Server\app\repository\whmcs\Config;
use TSSGGSModule\App\Helpers\EmailTemplates;
use TSSGGSModule\App\Libs\Subscriptions\AcmeHelpers;

class CreateAccount {


    public function run($params)
    {
        $whmcsProductId = $params['pid'];
        $serviceId = $params['serviceid'];
        $userId = $params['userid'];

        $imported = isset($_SESSION['TSSGGSModule']['importedServices']) && is_array($_SESSION['TSSGGSModule']['importedServices'])
            && in_array($serviceId, $_SESSION['TSSGGSModule']['importedServices']);

        // TLS certificate: bought at once without its details - the gateway returns the certificate token, shown to
        // the client to complete the order here or in any plugin (cPanel, Plesk ...). When the gateway refuses it
        // (balance, product) nothing is stored and the error is returned: WHMCS keeps the service Pending and the
        // admin runs Module Create again.
        $serviceSSL = SSL::getByServiceId($serviceId);
        if (!$imported && \TSSGGSModule\App\Libs\Certificates\IncompleteOrder::appliesTo($whmcsProductId)
            && (is_null($serviceSSL) || ($serviceSSL->status === 'Awaiting Configuration' && empty($serviceSSL->remoteid)))) {
            \TSSGGSModule\App\Libs\Certificates\IncompleteOrder::ensure($serviceId, $whmcsProductId, $params['model']->billingcycle,
                \TSSGGSModule\App\Libs\Billing\SanUpgrade::paidQuantities($params));
        }

        if (!is_null($serviceSSL)) {
            // A migrated legacy service ("setup on order" products) already has its row: adopt it instead of failing
            if ($serviceSSL->status === 'Awaiting Configuration' && empty($serviceSSL->remoteid)) {
                SSL::where('id', $serviceSSL->id)->update(['module' => basename(dirname(__DIR__, 2))]);
                $sslId = $serviceSSL->id;
            } else {
                throw new \Exception('The SSL order has already been created');
            }
        } else {
            $sslId = SSL::insertGetId([
                'userid' => $userId,
                'serviceid' => $serviceId,
                'remoteid' => '',
                'module' => basename(dirname(__DIR__, 2)),
                'certtype' => '',
                'completiondate' => '',
                'status' => 'Awaiting Configuration'
            ]);
        }
        if($imported)
        {
            $key = array_search($serviceId, $_SESSION['TSSGGSModule']['importedServices']);
            unset($_SESSION['TSSGGSModule']['importedServices'][$key]);
            return 'success';
        }

        if(AcmeHelpers::isAcmeWhmcsProduct($whmcsProductId))
        {
            EmailTemplates::sendEmail(EmailTemplates::SUBSCRIPTION_TEMPLATE, $serviceId, [
                'ssl_configuration_link' => (new Config())->getConfigureSSLUrl($sslId, $serviceId),
            ]);

            return 'success';
        }

        $gatewayType = \TSSGGSModule\App\Libs\ProductLines\GatewayOrderService::typeOfProduct($whmcsProductId);

        // CodeGuard has nothing for the client to fill in: the licence is ordered straight away from the client's own
        // name and e-mail address, and everything after that happens in the CodeGuard dashboard. A failed order leaves
        // the service waiting, and the client page offers to order again.
        if($gatewayType === \TSSGGSModule\App\Libs\ProductLines\CodeGuardService::class)
        {
            $ordered = true;
            try
            {
                // WHMCS sets the service to Active only after this function returns, hence the setup flag
                \TSSGGSModule\App\Libs\ProductLines\CodeGuardService::create($serviceId, [], true);
            }
            catch(\Throwable $e)
            {
                $ordered = false;
                \TSSGGSModule\App\Libs\Certificates\CertificateService::event($serviceId, 'error', 'CodeGuard licence could not be ordered: ' . $e->getMessage());
            }

            // "your licence is ready" only when it is; otherwise the client is pointed at the page, which offers to order
            EmailTemplates::sendEmail($ordered ? $gatewayType::configurationTemplate() : EmailTemplates::CONFIGURATION_TEMPLATE, $serviceId, [
                'ssl_configuration_link' => (new Config())->getConfigureSSLUrl($sslId, $serviceId),
            ]);

            return 'success';
        }

        // Mark certificates (VMC / CMC): TheSSLStore takes no order details through the API. The invite is bought
        // straight away and the client completes the enrolment (organization, logo, trademark) on the certificate
        // authority's page; the e-mail carries that link. A failed order leaves the service waiting, and the client
        // page offers to order again.
        if($gatewayType === \TSSGGSModule\App\Libs\ProductLines\MarkCertificateService::class)
        {
            $configurationLink = (new Config())->getConfigureSSLUrl($sslId, $serviceId);
            try
            {
                \TSSGGSModule\App\Libs\ProductLines\MarkCertificateService::create($serviceId, true);
                \TSSGGSModule\App\Libs\ProductLines\MarkCertificateService::sendEnrollmentEmail($serviceId, $configurationLink);
            }
            catch(\Throwable $e)
            {
                \TSSGGSModule\App\Libs\Certificates\CertificateService::event($serviceId, 'error', 'Mark certificate invite could not be ordered: ' . $e->getMessage());
                EmailTemplates::sendEmail(EmailTemplates::CONFIGURATION_TEMPLATE, $serviceId, [
                    'ssl_configuration_link' => $configurationLink,
                ]);
            }

            return 'success';
        }

        $template = $gatewayType ? $gatewayType::configurationTemplate() : EmailTemplates::CONFIGURATION_TEMPLATE;
        EmailTemplates::sendEmail($template, $serviceId, [
            'ssl_configuration_link' => (new Config())->getConfigureSSLUrl($sslId, $serviceId),
        ]);

        return 'success';
    }
}
