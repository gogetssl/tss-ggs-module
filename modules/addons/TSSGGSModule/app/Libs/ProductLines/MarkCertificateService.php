<?php

namespace TSSGGSModule\App\Libs\ProductLines;

use TSSGGSModule\App\Helpers\EmailTemplates;
use WHMCS\Database\Capsule;
use TSSGGSModule\App\Libs\Certificates\AddonCertificates;
use TSSGGSModule\App\Libs\Certificates\CertificateService;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;

/**
 * Mark certificates of TheSSLStore (DigiCert VMC - Verified Mark Certificate, CMC - Common Mark Certificate), ordered
 * through the gateway as invite orders (/certificates/mc/incomplete).
 *
 * TheSSLStore takes no order details for these products through the API (a normal order is refused, TSS-9013): the
 * module buys an invite right after payment and the client completes everything on TheSSLStore's enrolment page -
 * organization, the BIMI SVG logo, the trademark (or government mark) and the contact. So there is no order form.
 * The additional domains the client paid for (the product's SAN options) are bought with the invite
 * (domains {single, wildcard}); the client names them on the enrolment page.
 *
 * Statuses (GET /certificates/mc/{id}): incomplete (items[0].enrollment_link while the client has not finished the
 * enrolment) -> pending (DigiCert has the enrolment, vendor.id filled) -> active (issued, subscription.begin / end).
 * The cron and the client page read the order from time to time. Cancel / refund: POST /orders/{order id}/cancel.
 * The logo data of an issued VMC (VMCData) is not in the details yet (tracker MC-3).
 *
 * Renewal: a new invite order (the client enrols again: the mark is validated again for every certificate).
 *
 * Products: digicert_vmc, digicert_cmc (12 / 24 / 36 months); TheSSLStore only.
 *
 * Stored order (see GatewayOrderService) plus: enrollmentLink, token. tblhosting.domain is left as it is.
 */
class MarkCertificateService extends GatewayOrderService
{
    const CATEGORY     = 'mc';
    const REQUEST_NAME = 'mc';
    const LABEL        = 'Mark certificate';

    /** gateway products the module sells, per vendor */
    const PRODUCTS = ['TSS' => ['digicert_vmc', 'digicert_cmc']];

    public static function configurationTemplate()
    {
        return EmailTemplates::MC_ENROLLMENT_TEMPLATE;
    }

    public static function isMarkCertificateWhmcsProduct($whmcsProductId)
    {
        return static::isWhmcsProduct($whmcsProductId);
    }

    public static function isMarkCertificateService($serviceId)
    {
        return static::isService($serviceId);
    }

    public static function isSupportedRemoteProduct($vendor, $category, $remoteId = '')
    {
        return strtolower((string)$category) === self::CATEGORY
            && in_array((string)$remoteId, self::PRODUCTS[strtoupper((string)$vendor)] ?? [], true);
    }

    // ------------------------------------------------------------------ order

    /**
     * Buys the invite order: the answer carries the enrolment link the client completes
     *
     * @param bool $duringSetup called from the module's CreateAccount (the service is still Pending there)
     */
    public static function create($serviceId, $duringSetup = false)
    {
        [$service, $ssl] = $duringSetup ? static::requireSetupOrderable($serviceId) : static::requireOrderable($serviceId);

        $productId = (string)Capsule::table('tblproducts')->where('id', (int)$service->packageid)->value('configoption2');
        $term      = static::termForBillingCycle(AddonCertificates::billingCycleOf((int)$serviceId) ?? $service->billingcycle, static::availableTerms($service->packageid));
        $sans      = \TSSGGSModule\App\Libs\Billing\SanUpgrade::currentQuantities((int)$serviceId);
        $payload   = [
            'product' => ['id' => SSLTrustCenterApi::productId($productId), 'term' => $term],
            // the additional domains paid with the service: the client names them on the enrolment page
            'domains' => ['single' => max(0, (int)$sans['single']), 'wildcard' => max(0, (int)$sans['wildcard'])],
        ];

        // one order per service: a second call (setup run twice, double click) must not buy a second invite
        $locked = Capsule::table('tblsslorders')->where('id', $ssl->id)->where('status', 'Awaiting Configuration')->update(['status' => 'Configuration Submitted']);
        if(!$locked)
        {
            throw new \Exception('The ' . self::LABEL . ' has already been ordered');
        }
        try
        {
            $response = CertificateService::api($serviceId)->createMarkCertificateInvite($payload);
        }
        catch(\Exception $e)
        {
            Capsule::table('tblsslorders')->where('id', $ssl->id)->update(['status' => 'Awaiting Configuration']);
            throw $e;
        }

        $domain = (string)Capsule::table('tblhosting')->where('id', (int)$serviceId)->value('domain');
        $stored = static::saveCreated($serviceId, $ssl, [
            'request' => $payload,
            'term'    => $term,
        ], $response, $domain, self::LABEL . ' invite ordered (' . $payload['product']['id'] . ', ' . $term . ' months'
            . ($payload['domains']['single'] + $payload['domains']['wildcard'] ? ', additional domains ' . $payload['domains']['single'] . ' / wildcard ' . $payload['domains']['wildcard'] : '') . ')');

        return static::stored($serviceId) ?: $stored;
    }

    /**
     * The checks of requireOrderable() without "the service is active": WHMCS sets the service to Active only after the
     * module's CreateAccount has returned
     */
    protected static function requireSetupOrderable($serviceId)
    {
        $service = Capsule::table('tblhosting')->where('id', (int)$serviceId)->first(['id', 'userid', 'packageid', 'billingcycle', 'domainstatus', 'amount']);
        if(!$service || !static::isWhmcsProduct($service->packageid))
        {
            throw new \Exception('This service is not a ' . self::LABEL);
        }
        $ssl = CertificateService::sslOrder($serviceId);
        if(!$ssl)
        {
            throw new \Exception('The create action has not been initialized');
        }
        if(static::isOrdered($serviceId) || $ssl->status !== 'Awaiting Configuration')
        {
            throw new \Exception('The ' . self::LABEL . ' has already been ordered');
        }

        return [$service, $ssl];
    }

    /** the enrolment link while the client has not completed it, '' otherwise */
    public static function enrollmentLink(array $stored)
    {
        return ($stored['status'] ?? '') === 'incomplete' ? (string)($stored['enrollmentLink'] ?? '') : '';
    }

    /** sends the client the enrolment link (after the order and after a renewal order) */
    public static function sendEnrollmentEmail($serviceId, $configurationLink = '')
    {
        $stored = static::stored($serviceId);
        if(static::enrollmentLink($stored) === '')
        {
            return;
        }
        EmailTemplates::sendEmail(EmailTemplates::MC_ENROLLMENT_TEMPLATE, $serviceId, [
            'mc_enrollment_link'     => (string)$stored['enrollmentLink'],
            'ssl_configuration_link' => (string)$configurationLink,
        ]);
    }

    // ------------------------------------------------------------------ cancel / renewal

    /** cancelled as an order (POST /orders/{order id}/cancel): cancel and refund */
    public static function cancel($serviceId, $reason)
    {
        $stored = static::stored($serviceId);
        if(empty($stored['orderId']) || in_array($stored['status'] ?? '', array_diff(static::FINAL_STATUSES, ['active']), true))
        {
            return false;
        }

        CertificateService::api($serviceId)->cancelOrder((int)$stored['orderId'], $reason);

        $stored['status'] = 'cancelled';
        static::save($serviceId, $stored);
        Capsule::table('tblsslorders')->where('serviceid', (int)$serviceId)->update(['status' => 'Cancelled', 'updated_at' => date('Y-m-d H:i:s')]);

        return true;
    }

    /**
     * A paid renewal: a new invite order, the client enrols again (a mark certificate is validated again every time)
     *
     * @return string 'kept' (the current order is still open), 'ordered' or '' (nothing ordered yet)
     */
    public static function renewal($serviceId)
    {
        $before = static::stored($serviceId);
        if(empty($before['itemId']))
        {
            return '';
        }
        if(!static::resetForRenewal($serviceId))
        {
            return 'kept';
        }
        try
        {
            static::create($serviceId);
            static::sendEnrollmentEmail($serviceId);
            CertificateService::event($serviceId, 'info', self::LABEL . ' renewal: a new invite was ordered, the client enrols again');
        }
        catch(\Throwable $e)
        {
            // the service waits for the order: the client page offers to order the invite
            CertificateService::event($serviceId, 'error', self::LABEL . ' renewal invite could not be ordered: ' . $e->getMessage());
        }

        return 'ordered';
    }

    public static function canRenewWithSameDetails(array $stored)
    {
        return true;
    }

    // ------------------------------------------------------------------ hooks

    /** the enrolment link and its token (only while the order is incomplete) */
    protected static function applyItem(array $stored, array $item)
    {
        if(!empty($item['enrollment_link']))
        {
            $stored['enrollmentLink'] = (string)$item['enrollment_link'];
        }
        if(!empty($item['token']))
        {
            $stored['token'] = (string)$item['token'];
        }

        return $stored;
    }

    /** the organization is validated on TheSSLStore's enrolment page, not announced by the module */
    protected static function notifiesOrganizationValidation()
    {
        return false;
    }

    protected static function previousEntry(array $stored)
    {
        return ['term' => $stored['term'] ?? null];
    }
}
