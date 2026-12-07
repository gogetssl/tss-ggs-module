<?php

namespace TSSGGSModule\App\Libs\ProductLines;

use TSSGGSModule\App\Helpers\EmailTemplates;
use WHMCS\Database\Capsule;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use TSSGGSModule\App\Libs\Certificates\AddonCertificates;
use TSSGGSModule\App\Libs\Certificates\CertificateService;

/**
 * LEI codes (Legal Entity Identifier), ordered through the gateway (/lei).
 *
 * An LEI is registered with the LEI issuer for the legal entity the client enters after paying (name, registration
 * number, jurisdiction, addresses) and the person signing the application.
 *
 * order.status is the general cycle: processing (new_order, renew, processing), pending (the issuer waits for the
 * client's confirmation, or finishes), active, failed, cancelled, revoked (by the issuer), expired. failed is kept as
 * pending in WHMCS for a registration (Vlad, 2026-11-30): the gateway reports the vendor status "pending" as failed,
 * also while the issuer still works on the record (sandbox: failed for a few minutes, then need_action), so the order
 * stays open and is read again. items[].vendor.status is the exact stage (items[].status before 2026-12-07):
 * need_action (the client confirms the submitted data: POST /lei/{id}/confirm) -> user_confirmed -> pre_issue -> active.
 * The data shown for the confirmation is the submitted organization and signatory: the issuer's own data is not
 * available before issue. Submitted data can not be changed (a client with wrong data contacts support; an LEI no longer
 * needed is cancelled).
 *
 * Validity: items[].subscription {begin, end} (valid_from / valid_till before 2026-12-07) = issue date + the bought term
 * (1-5 years); the issuer does the yearly GLEIF renewals within it.
 * Renewal: from 60 days before subscription.end (or after it), POST /lei/{id}/renew creates a new LEI record (its own id)
 * that replaces the old one once the issuer confirms - the service follows the new record.
 *
 * Transfer (M-27, gateway 2026-12-07): an LEI issued elsewhere is moved to the vendor and renewed for 12 months. The
 * same LEI service (161 / 162) orders the vendor's transfer product (GoGetSSL 165) with the LEI number and the signatory
 * (e-mail and phone required). The module checks the number with GLEIF first: the gateway does not, and the issuer
 * refuses an unknown or non-transferable LEI only later. Vendor stages: new_order -> processing (the issuer accepted the
 * import) -> active (imported, subscription.end = the next GLEIF renewal date); no confirmation step. A refused import
 * is order.status failed (vendor status pending) - final for a transfer: the reason is with the vendor's support only.
 * A transferred LEI renews as any other (POST /lei/{id}/renew).
 *
 * Vendors: GoGetSSL only for now (161 LEI Code, 162 LEI Code PRO, 165 transfer). TheSSLStore is planned: add its
 * products to PRODUCTS and TRANSFER_PRODUCTS.
 *
 * Stored order (see GatewayOrderService) plus: itemStatus, leiNumber, registrationAuthorityId, legalName, legalEntity,
 * signingAuthority, isRenewal, isTransfer. tblhosting.domain = the legal name.
 */
class LeiService extends GatewayOrderService
{
    const CATEGORY     = 'lei';
    const REQUEST_NAME = 'lei';
    const LABEL        = 'LEI';

    /** gateway products the module sells, per vendor */
    const PRODUCTS = ['GGS' => ['161', '162']];

    /** the vendor's product that transfers an existing LEI (ordered from a PRODUCTS service), and its only term */
    const TRANSFER_PRODUCTS = ['GGS' => '165'];
    const TRANSFER_TERM     = 12;

    /**
     * GLEIF managing LOU (LEI issuer) of the vendor's LEIs: an LEI it already manages can not be transferred to it
     * (the issuer refuses the import). GoGetSSL = RapidLEI, LOU Ubisecure Oy 529900T8BM49AURSDO55.
     */
    const ISSUER_LOUS = ['GGS' => ['529900T8BM49AURSDO55']];

    /** GLEIF registration statuses of an LEI that can not be transferred (the entity no longer exists / the LEI was replaced) */
    const NOT_TRANSFERABLE = ['RETIRED', 'ANNULLED', 'DUPLICATE', 'MERGED', 'TRANSFERRED'];

    /** terms the gateway sells (months) */
    const TERMS = [12, 24, 36, 48, 60];

    /** final order statuses: as for the other product types, without failed (kept as pending, see applyDetails) */
    const FINAL_STATUSES = ['active', 'expired', 'cancelled', 'rejected', 'revoked', 'refunded'];

    /** items[].status stages that refine an open order (order.status processing / pending) */
    const STAGES = ['need_action', 'user_confirmed', 'pre_issue'];

    /** the gateway takes a renewal from this many days before valid_till */
    const RENEWAL_WINDOW_DAYS = 60;

    /** the gateway's text rule: no field may hold these (quotes are fine: names go to the issuer as registered) */
    const FORBIDDEN_TEXT = '/[<>{}%*;=\x00-\x1F\x7F]/u';

    /** field => max length */
    const ENTITY_LENGTHS  = ['legal_name' => 150, 'registration_authority_entity_id' => 50];
    const ADDRESS_LENGTHS = ['address_line_1' => 100, 'city' => 50, 'region' => 50, 'postal_code' => 50];
    const ADDRESS_REQUIRED = ['address_line_1', 'city', 'region', 'postal_code', 'country'];
    const NAME_LENGTH      = 50;
    const EMAIL_LENGTH     = 100;
    const PHONE_PATTERN    = '/^\+?[0-9][0-9 ().\-]{5,29}$/';

    public static function configurationTemplate()
    {
        return EmailTemplates::LEI_CONFIGURATION_TEMPLATE;
    }

    public static function isLeiWhmcsProduct($whmcsProductId)
    {
        return static::isWhmcsProduct($whmcsProductId);
    }

    public static function isLeiService($serviceId)
    {
        return static::isService($serviceId);
    }

    public static function isSupportedRemoteProduct($vendor, $category, $remoteId = '')
    {
        return strtolower((string)$category) === self::CATEGORY
            && in_array((string)$remoteId, self::PRODUCTS[strtoupper((string)$vendor)] ?? [], true);
    }

    // ------------------------------------------------------------------ order data

    /**
     * The legal entity part of the order, checked against the gateway's rules.
     *
     * @param array $input   legal_name, registration_authority_entity_id, legal_jurisdiction, incorporation_date,
     *                       legal_address{}, hq_differs, headquarters_address{}, level2_available / _consolidated / _ultimate
     * @param array $error   filled with [language key, field] when the data is refused
     * @return array|null
     */
    public static function legalEntity(array $input, &$error = null)
    {
        $error  = null;
        $entity = [];
        foreach(self::ENTITY_LENGTHS as $field => $length)
        {
            $value = self::clean($input[$field] ?? '');
            if($value === '')
            {
                $error = ['leiFieldRequired', $field];

                return null;
            }
            if(!self::allowed($value) || mb_strlen($value) > $length)
            {
                $error = ['leiFieldInvalid', $field];

                return null;
            }
            $entity[$field] = $value;
        }

        $jurisdiction = strtoupper(self::clean($input['legal_jurisdiction'] ?? ''));
        if(!preg_match('/^[A-Z]{2}(-[A-Z0-9]{1,3})?$/', $jurisdiction))
        {
            $error = ['leiFieldInvalid', 'legal_jurisdiction'];

            return null;
        }
        $entity['legal_jurisdiction'] = $jurisdiction;

        $date = self::clean($input['incorporation_date'] ?? '');
        if($date !== '')
        {
            $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
            if(!$parsed || $parsed->format('Y-m-d') !== $date || $parsed > new \DateTime())
            {
                $error = ['leiFieldInvalid', 'incorporation_date'];

                return null;
            }
            $entity['incorporation_date'] = $date;
        }

        $legal = self::address((array)($input['legal_address'] ?? []), 'legal', $error);
        if($legal === null)
        {
            return null;
        }
        $entity['legal_address']        = $legal;
        $entity['headquarters_address'] = null;
        if(!empty($input['hq_differs']))
        {
            $headquarters = self::address((array)($input['headquarters_address'] ?? []), 'hq', $error);
            if($headquarters === null)
            {
                return null;
            }
            $entity['headquarters_address'] = $headquarters;
        }

        $entity['parents'] = [
            'direct'   => !empty($input['level2_available']) && !empty($input['level2_consolidated']),
            'ultimate' => !empty($input['level2_available']) && !empty($input['level2_ultimate']),
        ];

        return $entity;
    }

    /** the module's legal entity as the gateway's organization object */
    public static function toOrganization(array $entity)
    {
        $organization = [
            'name'                => (string)($entity['legal_name'] ?? ''),
            'registration_number' => (string)($entity['registration_authority_entity_id'] ?? ''),
            'jurisdiction'        => (string)($entity['legal_jurisdiction'] ?? ''),
        ];
        if(!empty($entity['incorporation_date']))
        {
            $organization['incorporation_date'] = $entity['incorporation_date'];
        }
        $organization['legal_address'] = $entity['legal_address'] ?? null;
        if(!empty($entity['headquarters_address']))
        {
            $organization['headquarters_address'] = $entity['headquarters_address'];
        }
        $parents = (array)($entity['parents'] ?? []);
        if(!empty($parents['direct']) || !empty($parents['ultimate']))
        {
            $organization['parents'] = ['direct' => !empty($parents['direct']), 'ultimate' => !empty($parents['ultimate'])];
        }

        return $organization;
    }

    /** the gateway's organization object (or the older legal_entity) as the module's legal entity */
    public static function fromOrganization(array $organization)
    {
        if(isset($organization['legal_name']))
        {
            return $organization;
        }
        $entity = [
            'legal_name'                       => (string)($organization['name'] ?? ''),
            'registration_authority_entity_id' => (string)($organization['registration_number'] ?? ''),
            'legal_jurisdiction'               => (string)($organization['jurisdiction'] ?? ''),
        ];
        foreach(['incorporation_date', 'legal_address', 'headquarters_address', 'parents'] as $field)
        {
            if(array_key_exists($field, $organization))
            {
                $entity[$field] = $organization[$field];
            }
        }

        return $entity;
    }

    /** an address in the gateway format, or null with $error = [key, '<prefix>_<field>'] */
    protected static function address(array $input, $prefix, &$error)
    {
        $address = [];
        foreach(['address_line_1', 'city', 'region', 'postal_code', 'country'] as $field)
        {
            $value = self::clean($input[$field] ?? '');
            if($field === 'country')
            {
                $value = strtoupper($value);
            }
            if($value === '')
            {
                if(in_array($field, self::ADDRESS_REQUIRED, true))
                {
                    $error = ['leiFieldRequired', $prefix . '_' . $field];

                    return null;
                }
                $address[$field] = null;
                continue;
            }
            $invalid = $field === 'country'
                ? !preg_match('/^[A-Z]{2}$/', $value)
                : (!self::allowed($value) || mb_strlen($value) > self::ADDRESS_LENGTHS[$field]);
            if($invalid)
            {
                $error = ['leiFieldInvalid', $prefix . '_' . $field];

                return null;
            }
            $address[$field] = $value;
        }

        return $address;
    }

    /**
     * The person signing the application: ['first_name' => .., 'last_name' => .. (, 'email', 'phone')] or null with $error
     *
     * @param bool $contact e-mail and phone are required (transfer: the issuer contacts the signatory)
     */
    public static function signingAuthority(array $input, &$error = null, $contact = false)
    {
        $error  = null;
        $person = [];
        foreach(['first_name', 'last_name'] as $field)
        {
            $value = self::clean($input[$field] ?? '');
            if($value === '')
            {
                $error = ['leiFieldRequired', 'signing_' . $field];

                return null;
            }
            if(!self::allowed($value) || mb_strlen($value) > self::NAME_LENGTH)
            {
                $error = ['leiFieldInvalid', 'signing_' . $field];

                return null;
            }
            $person[$field] = $value;
        }
        if(!$contact)
        {
            return $person;
        }

        $email = self::clean($input['email'] ?? '');
        if($email === '')
        {
            $error = ['leiFieldRequired', 'signing_email'];

            return null;
        }
        if(mb_strlen($email) > self::EMAIL_LENGTH || !filter_var($email, FILTER_VALIDATE_EMAIL))
        {
            $error = ['leiFieldInvalid', 'signing_email'];

            return null;
        }
        $phone = self::clean($input['phone'] ?? '');
        if($phone === '')
        {
            $error = ['leiFieldRequired', 'signing_phone'];

            return null;
        }
        if(!preg_match(self::PHONE_PATTERN, $phone))
        {
            $error = ['leiFieldInvalid', 'signing_phone'];

            return null;
        }
        $person['email'] = $email;
        $person['phone'] = $phone;

        return $person;
    }

    /**
     * An LEI number as the gateway takes it (ISO 17442: 18 letters / digits + 2 check digits, mod 97 = 1), or null
     */
    public static function leiNumber($value)
    {
        $value = strtoupper(preg_replace('/\s+/', '', self::clean($value)));
        if(!preg_match('/^[A-Z0-9]{18}[0-9]{2}$/', $value))
        {
            return null;
        }
        // ISO 7064 mod 97-10: letters as 10..35, the whole number mod 97 must be 1 (taken in pieces: no big integers)
        $digits = '';
        foreach(str_split($value) as $char)
        {
            $digits .= ctype_digit($char) ? $char : (string)(ord($char) - 55);
        }
        $rest = 0;
        foreach(str_split($digits, 7) as $piece)
        {
            $rest = (int)($rest . $piece) % 97;
        }

        return $rest === 1 ? $value : null;
    }

    /** the vendor's own LEI issuers (GLEIF managing LOU numbers) for the service */
    public static function issuerLous($serviceId)
    {
        $vendor = strtoupper((string)\TSSGGSModule\App\Libs\Gateway\CrossVendor::vendorOfService($serviceId));

        return self::ISSUER_LOUS[$vendor] ?? [];
    }

    /**
     * Whether the GLEIF record (LeiCompanySearch::lookup) can be transferred: null = yes, else the language key of the reason
     *
     * @param string[] $issuerLous the vendor's own LEI issuers (issuerLous()): an LEI they already manage is refused
     */
    public static function transferRefusal($record, array $issuerLous = [])
    {
        if($record === null)
        {
            // GLEIF did not answer: the order goes ahead, the issuer checks the number
            return null;
        }
        if(!$record)
        {
            return 'leiTransferNotFound';
        }
        if(in_array(strtoupper((string)($record['lei_status'] ?? '')), self::NOT_TRANSFERABLE, true))
        {
            return 'leiTransferNotTransferable';
        }
        if(in_array(strtoupper((string)($record['managing_lou'] ?? '')), array_map('strtoupper', $issuerLous), true))
        {
            return 'leiTransferAlreadyManaged';
        }

        return null;
    }

    protected static function clean($value)
    {
        // WHMCS hands request data HTML-encoded (" arrives as &quot;): the gateway gets the plain text
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    protected static function allowed($value)
    {
        return !preg_match(self::FORBIDDEN_TEXT, $value);
    }

    // ------------------------------------------------------------------ orders

    /**
     * What the order page needs: term, renewal (the issued LEI the next order renews) and the data of the last order
     */
    public static function orderContext($serviceId)
    {
        $packageId = (int)Capsule::table('tblhosting')->where('id', (int)$serviceId)->value('packageid');
        $stored    = static::stored($serviceId);
        $previous  = (array)($stored['previous'] ?? []);
        $last      = $previous ? (array)end($previous) : [];

        return [
            'term'    => static::term($serviceId, $packageId),
            // an issued LEI is renewed (POST /lei/{id}/renew); a rejected / cancelled / refused one is ordered again
            // (a transfer has its LEI number from the start, so the number alone does not mean issued)
            'renewal' => !empty($last['itemId']) && !empty($last['leiNumber']) && in_array($last['status'] ?? 'active', ['active', 'expired'], true) ? $last : null,
            'last'    => $last,
        ];
    }

    protected static function term($serviceId, $packageId)
    {
        $cycle = AddonCertificates::billingCycleOf((int)$serviceId) ?? (string)Capsule::table('tblhosting')->where('id', (int)$serviceId)->value('billingcycle');

        return static::termForBillingCycle($cycle, static::availableTerms($packageId) ?: self::TERMS);
    }

    /**
     * Places a new LEI order (first order, or after a rejected / cancelled one)
     */
    public static function create($serviceId, array $legalEntity, array $signingAuthority)
    {
        [$service, $ssl] = static::requireOrderable($serviceId);

        $productId = (string)Capsule::table('tblproducts')->where('id', (int)$service->packageid)->value('configoption2');
        $term      = static::term($serviceId, $service->packageid);
        $payload   = [
            'product'           => ['id' => SSLTrustCenterApi::productId($productId), 'term' => $term],
            'organization' => static::toOrganization($legalEntity),
            'signatory'    => $signingAuthority,
        ];

        $response = static::placeLocked($serviceId, $ssl, function() use ($serviceId, $payload) {
            return CertificateService::api($serviceId)->createLei($payload);
        });

        return static::saveCreated($serviceId, $ssl, [
            'request'          => $payload,
            'term'             => $term,
            'legalName'        => $legalEntity['legal_name'],
            'legalEntity'      => $legalEntity,
            'signingAuthority' => $signingAuthority,
        ], $response, $legalEntity['legal_name'], 'LEI ordered for ' . $legalEntity['legal_name']);
    }

    /** the vendor's transfer product for the service, '' when the vendor has none */
    public static function transferProduct($serviceId)
    {
        $vendor = strtoupper((string)\TSSGGSModule\App\Libs\Gateway\CrossVendor::vendorOfService($serviceId));

        return (string)(self::TRANSFER_PRODUCTS[$vendor] ?? '');
    }

    /**
     * Transfers an existing LEI to the vendor (and renews it for 12 months): the vendor's transfer product, ordered from
     * this LEI service
     *
     * @param string $leiNumber checked (leiNumber())
     * @param array  $signatory with e-mail and phone (signingAuthority(.., true))
     * @param array  $gleif     the GLEIF record of the number ([] / null: unknown), for the legal name shown until the
     *                          gateway has the entity
     */
    public static function transfer($serviceId, $leiNumber, array $signatory, $gleif = null)
    {
        [, $ssl] = static::requireOrderable($serviceId);
        $product = static::transferProduct($serviceId);
        if($product === '')
        {
            throw new \Exception('The vendor of this service does not transfer LEI codes');
        }

        $payload = [
            'product'    => ['id' => SSLTrustCenterApi::productId($product), 'term' => self::TRANSFER_TERM],
            'lei_number' => $leiNumber,
            'signatory'  => $signatory,
        ];

        $response = static::placeLocked($serviceId, $ssl, function() use ($serviceId, $payload) {
            return CertificateService::api($serviceId)->createLei($payload);
        });

        $legalName = trim((string)($gleif['legal_name'] ?? '')) ?: $leiNumber;

        return static::saveCreated($serviceId, $ssl, [
            'request'          => $payload,
            'term'             => self::TRANSFER_TERM,
            'leiNumber'        => $leiNumber,
            'legalName'        => $legalName,
            'legalEntity'      => [],
            'signingAuthority' => $signatory,
            'isTransfer'       => true,
            'isRenewal'        => false,
        ], $response, $legalName, 'LEI ' . $leiNumber . ' transfer ordered');
    }

    /**
     * Renews the issued LEI of the last order: a new order and a new LEI record that replaces it once issued
     *
     * @param bool       $level1Same       the legal entity data is unchanged (false: the issuer checks it again)
     * @param array|null $signingAuthority null: the signing authority of the LEI
     */
    public static function renew($serviceId, $level1Same, array $signingAuthority = null)
    {
        [$service, $ssl] = static::requireOrderable($serviceId);
        $renewal = static::orderContext($serviceId)['renewal'];
        if(!$renewal)
        {
            throw new \Exception('There is no issued LEI to renew');
        }

        $term    = static::term($serviceId, $service->packageid);
        $payload = ['organization_changed' => !$level1Same, 'term' => $term];
        if($signingAuthority)
        {
            $payload['signatory'] = $signingAuthority;
        }

        $response = static::placeLocked($serviceId, $ssl, function() use ($serviceId, $renewal, $payload) {
            return CertificateService::api($serviceId)->renewLei((int)$renewal['itemId'], $payload);
        });

        $legalName = (string)($renewal['legalName'] ?? '');

        return static::saveCreated($serviceId, $ssl, [
            'request'          => $payload + ['renews' => (int)$renewal['itemId']],
            'term'             => $term,
            'legalName'        => $legalName,
            'legalEntity'      => (array)($renewal['legalEntity'] ?? []),
            'signingAuthority' => $signingAuthority ?: (array)($renewal['signingAuthority'] ?? []),
            // the gateway no longer says is_renewal (2026-12-07): the module knows it ordered a renewal
            'isRenewal'        => true,
            'isTransfer'       => false,
        ], $response, $legalName, 'LEI ' . ($renewal['leiNumber'] ?? '') . ' renewal ordered' . ($level1Same ? '' : ' (legal entity data changed)'));
    }

    /** one order per service: a second submit (double click, two tabs) must not order again */
    protected static function placeLocked($serviceId, $ssl, callable $call)
    {
        $locked = Capsule::table('tblsslorders')->where('id', $ssl->id)->where('status', 'Awaiting Configuration')->update(['status' => 'Configuration Submitted']);
        if(!$locked)
        {
            throw new \Exception('The LEI has already been ordered');
        }
        try
        {
            return $call();
        }
        catch(\Exception $e)
        {
            // not ordered: the client can correct the data and submit again
            Capsule::table('tblsslorders')->where('id', $ssl->id)->update(['status' => 'Awaiting Configuration']);
            throw $e;
        }
    }

    /**
     * Renewal with the same details: the LEI is renewed with unchanged legal entity data and signing authority
     */
    public static function canRenewWithSameDetails(array $stored)
    {
        return !empty($stored['itemId']) && !empty($stored['leiNumber']);
    }

    protected static function renewWithSameDetails($serviceId, array $before)
    {
        if(!static::canRenewWithSameDetails($before))
        {
            return false;
        }
        static::renew($serviceId, true);

        return true;
    }

    /** LEI orders are cancelled as orders (POST /orders/{order id}/cancel) */
    public static function cancel($serviceId, $reason)
    {
        $stored = static::stored($serviceId);
        if(empty($stored['orderId']) || empty($stored['itemId']) || in_array($stored['status'] ?? '', array_diff(static::FINAL_STATUSES, ['active']), true))
        {
            return false;
        }

        CertificateService::api($serviceId)->cancelOrder((int)$stored['orderId'], $reason);

        $stored['status'] = 'cancelled';
        static::save($serviceId, $stored);
        Capsule::table('tblsslorders')->where('serviceid', (int)$serviceId)->update(['status' => 'Cancelled', 'updated_at' => date('Y-m-d H:i:s')]);

        return true;
    }

    // ------------------------------------------------------------------ status and confirmation

    /**
     * The status to show: the exact stage (items[].status) while the order is open, else the order's status.
     */
    public static function displayStatus(array $stored)
    {
        $status = strtolower((string)($stored['status'] ?? ''));
        $stage  = strtolower((string)($stored['itemStatus'] ?? ''));
        if(in_array($status, ['processing', 'pending'], true) && in_array($stage, self::STAGES, true))
        {
            return $stage;
        }

        return $status !== '' ? $status : 'processing';
    }

    /** the order read again; a new stage within the same order status goes to the service log */
    public static function refresh($serviceId)
    {
        $before = static::displayStatus(static::stored($serviceId));
        $stored = parent::refresh($serviceId);
        $after  = static::displayStatus($stored);
        if($after !== $before && in_array($after, self::STAGES, true))
        {
            CertificateService::event($serviceId, 'info', 'LEI stage: ' . $before . ' -> ' . $after);
        }

        return $stored;
    }

    /** the issuer waits for the client to confirm the submitted data */
    public static function needsConfirmation(array $stored)
    {
        return !empty($stored['itemId']) && static::displayStatus($stored) === 'need_action';
    }

    /**
     * The client confirms the submitted data (POST /lei/{id}/confirm); the LEI record is read again afterwards
     *
     * @return array|null the stored order after the confirmation, null when the LEI waits for none (any more)
     */
    public static function confirm($serviceId)
    {
        // the stage is read from the gateway first: the issuer may have moved on since the page was shown
        $stored = static::refresh($serviceId);
        if(!static::needsConfirmation($stored))
        {
            return null;
        }

        CertificateService::api($serviceId)->confirmLei((int)$stored['itemId']);
        CertificateService::event($serviceId, 'info', 'LEI data confirmed by the client (LEI record #' . (int)$stored['itemId'] . ')');

        try
        {
            return static::refresh($serviceId);
        }
        catch(\Throwable $e)
        {
            // confirmed: the next refresh shows the new stage
            return $stored;
        }
    }

    /**
     * The Renew button: the module's window before the due date, and not before the gateway takes a renewal
     * (60 days before valid_till)
     */
    public static function renewalOpen($serviceId)
    {
        if(!parent::renewalOpen($serviceId))
        {
            return false;
        }
        $till = strtotime((string)(static::stored($serviceId)['validTill'] ?? ''));

        return !$till || $till - self::RENEWAL_WINDOW_DAYS * 86400 <= time();
    }

    // ------------------------------------------------------------------ hooks

    /**
     * A registration's failed is pending in WHMCS: the order stays open and the client page and the cron keep reading
     * it. A transfer's failed is the issuer's refusal of the import and stays failed (it can still become rejected).
     */
    protected static function applyDetails(array $stored, $response)
    {
        $stored = parent::applyDetails($stored, $response);
        if(($stored['status'] ?? '') === 'failed' && empty($stored['isTransfer']))
        {
            $stored['status'] = 'pending';
        }

        return $stored;
    }

    /** a transfer the issuer refused (failed / rejected) */
    public static function transferRefused(array $stored)
    {
        return !empty($stored['isTransfer']) && in_array($stored['status'] ?? '', ['failed', 'rejected'], true);
    }

    /**
     * The LEI item; since 2026-12-07 shaped like a certificate item (vendor.status, subscription {begin, end} - read by
     * applyDetails - and organization.registration_authority_id). The older flat fields are still read.
     */
    protected static function applyItem(array $stored, array $item)
    {
        $stage = $item['vendor']['status'] ?? ($item['status'] ?? null);
        if(!empty($stage) && is_string($stage))
        {
            $stored['itemStatus'] = strtolower($stage);
        }
        if(!empty($item['lei_number']))
        {
            $stored['leiNumber'] = strtoupper((string)$item['lei_number']);
        }
        $raId = $item['organization']['registration_authority_id'] ?? ($item['registration_authority_id'] ?? '');
        if(!empty($raId))
        {
            $stored['registrationAuthorityId'] = (string)$raId;
        }
        foreach(['valid_from' => 'validFrom', 'valid_till' => 'validTill'] as $from => $to)
        {
            if(!empty($item[$from]) && empty($item['subscription']))
            {
                $stored[$to] = (string)$item[$from];
            }
        }
        $organization = $item['organization'] ?? ($item['legal_entity'] ?? null);
        if(is_array($organization) && (!empty($organization['name']) || !empty($organization['legal_name'])))
        {
            $stored['legalEntity'] = static::fromOrganization($organization);
            $stored['legalName']   = $stored['legalEntity']['legal_name'];
        }
        $signatory = $item['signatory'] ?? ($item['signing_authority'] ?? null);
        if(!empty($signatory) && is_array($signatory))
        {
            // a contact object: first_name, last_name, title, phone, email (empty values dropped)
            $stored['signingAuthority'] = array_filter($signatory, function($value) { return $value !== null && $value !== ''; });
        }
        // the gateway dropped registered_*: the submitted organization is what is shown
        unset($stored['registeredLegalAddress'], $stored['registeredHeadquartersAddress']);
        if(isset($item['is_renewal']))
        {
            $stored['isRenewal'] = (bool)$item['is_renewal'];
        }

        return $stored;
    }

    protected static function previousEntry(array $stored)
    {
        return [
            'isTransfer'       => !empty($stored['isTransfer']),
            'leiNumber'        => $stored['leiNumber'] ?? '',
            'legalName'        => $stored['legalName'] ?? '',
            'legalEntity'      => $stored['legalEntity'] ?? [],
            'signingAuthority' => $stored['signingAuthority'] ?? [],
        ];
    }

    /** "LEI Issued" e-mail (also after a renewal: the registration period moved) */
    protected static function onStatusChange($serviceId, $previousStatus, array $stored)
    {
        if(($stored['status'] ?? '') !== 'active')
        {
            return;
        }

        EmailTemplates::sendEmail(EmailTemplates::LEI_ISSUED_TEMPLATE, $serviceId, [
            'lei_number'     => (string)($stored['leiNumber'] ?? ''),
            'lei_legal_name' => (string)($stored['legalName'] ?? ''),
            'lei_valid_till' => (string)($stored['validTill'] ?? ''),
            'lei_is_renewal' => !empty($stored['isRenewal']) ? 1 : 0,
        ]);
    }

    /** the GLEIF page of an LEI */
    public static function gleifUrl($leiNumber)
    {
        return 'https://search.gleif.org/#/record/' . rawurlencode(strtoupper((string)$leiNumber));
    }
}
