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
 * After the enrolment the details carry the mark (type, registration, citation, the logo as SVG markup and, once
 * issued, DigiCert's hosted logo and certificate), the domains with their approval and the additional domains; the
 * enrolment link then opens the logo step (upload or change the logo). The logo is kept in MarkLogos.
 *
 * Renewal: a new invite order (the client enrols again: the mark is validated again for every certificate).
 *
 * Products: digicert_vmc, digicert_cmc (12 / 24 / 36 months); TheSSLStore only.
 *
 * Stored order (see GatewayOrderService) plus: enrollmentLink, token, domains [{name, approved}], san {single,
 * wildcard}, mark {type, logoUrl, certificateUrl, registration {number, country, state, locality}, citation}.
 * tblhosting.domain is left as it is.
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

    /** the service whose order refresh() is reading (applyItem() stores its logo) */
    protected static $refreshing = 0;

    /** the enrolment link while the client has not completed it, '' otherwise */
    public static function enrollmentLink(array $stored)
    {
        return ($stored['status'] ?? '') === 'incomplete' ? (string)($stored['enrollmentLink'] ?? '') : '';
    }

    /** after the enrolment the same link opens the logo step: upload or change the logo ('' when closed) */
    public static function logoLink(array $stored)
    {
        return in_array($stored['status'] ?? '', ['pending', 'processing', 'active'], true) ? (string)($stored['enrollmentLink'] ?? '') : '';
    }

    /** the mark type in words (DigiCert's value when it is not known) */
    public static function markTypeLabel($type)
    {
        $labels = [
            'registered_mark'          => 'Registered trademark',
            'government_mark'          => 'Government mark',
            'prior_use_mark'           => 'Prior use mark',
            'modified_registered_mark' => 'Modified registered trademark',
        ];

        return $labels[(string)$type] ?? ucfirst(str_replace('_', ' ', (string)$type));
    }

    /** Reads the order and keeps the logo it carries (MarkLogos) */
    public static function refresh($serviceId)
    {
        static::$refreshing = (int)$serviceId;
        try
        {
            return parent::refresh($serviceId);
        }
        finally
        {
            static::$refreshing = 0;
        }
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

    /**
     * The enrolment link (after the enrolment: the logo step), its token (only while the order is incomplete), the
     * domains with their approval, the additional domains, the mark, the organization and its contacts (as entered on
     * the enrolment page). The logo itself goes to MarkLogos.
     */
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
        if(isset($item['domains']) && is_array($item['domains']))
        {
            $stored['domains'] = [];
            foreach($item['domains'] as $domain)
            {
                if(is_array($domain) && !empty($domain['name']))
                {
                    $stored['domains'][] = ['name' => (string)$domain['name'], 'approved' => !empty($domain['approved'])];
                }
            }
        }
        if(isset($item['san']) && is_array($item['san']))
        {
            $stored['san'] = ['single' => (int)($item['san']['single'] ?? 0), 'wildcard' => (int)($item['san']['wildcard'] ?? 0)];
        }
        if(isset($item['mark']) && is_array($item['mark']))
        {
            $mark         = $item['mark'];
            $registration = isset($mark['registration']) && is_array($mark['registration']) ? $mark['registration'] : [];
            $stored['mark'] = [
                'type'           => (string)($mark['type'] ?? ''),
                // shown as links: only web addresses (never javascript: or data:)
                'logoUrl'        => preg_match('~^https?://~i', (string)($mark['logo_url'] ?? '')) ? (string)$mark['logo_url'] : '',
                'certificateUrl' => preg_match('~^https?://~i', (string)($mark['certificate_url'] ?? '')) ? (string)$mark['certificate_url'] : '',
                'registration'   => [
                    'number'   => (string)($registration['number'] ?? ''),
                    'country'  => (string)($registration['country'] ?? ''),
                    'state'    => (string)($registration['state'] ?? ''),
                    'locality' => (string)($registration['locality'] ?? ''),
                ],
                'citation'       => (string)($mark['citation'] ?? ''),
            ];
            if(static::$refreshing && !empty($mark['logo']) && is_string($mark['logo']))
            {
                try
                {
                    MarkLogos::save(static::$refreshing, (int)($stored['orderId'] ?? 0), $mark['logo']);
                }
                catch(\Throwable $e)
                {
                    // the order details are saved all the same; the logo is stored on the next refresh
                    CertificateService::event(static::$refreshing, 'error', 'Mark certificate logo could not be stored: ' . $e->getMessage());
                }
            }
        }
        if(isset($item['organization']) && is_array($item['organization']))
        {
            $org = $item['organization'];
            $stored['organization'] = [];
            foreach(['id' => 'id', 'name' => 'name', 'assumed_name' => 'assumedName', 'unit' => 'unit', 'address' => 'address', 'address_2' => 'address2',
                     'locality' => 'locality', 'state' => 'state', 'postal_code' => 'postalCode', 'country' => 'country', 'phone' => 'phone', 'duns' => 'duns'] as $from => $to)
            {
                $stored['organization'][$to] = is_scalar($org[$from] ?? null) ? trim((string)$org[$from]) : '';
            }
        }
        if(isset($item['contacts']) && is_array($item['contacts']))
        {
            $stored['contacts'] = [];
            foreach(['administrator', 'technical'] as $role)
            {
                $contact = $item['contacts'][$role] ?? null;
                if(!is_array($contact))
                {
                    continue;
                }
                $stored['contacts'][$role] = [];
                foreach(['first_name' => 'firstName', 'last_name' => 'lastName', 'title' => 'title', 'email' => 'email', 'phone' => 'phone'] as $from => $to)
                {
                    $stored['contacts'][$role][$to] = is_scalar($contact[$from] ?? null) ? trim((string)$contact[$from]) : '';
                }
            }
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
