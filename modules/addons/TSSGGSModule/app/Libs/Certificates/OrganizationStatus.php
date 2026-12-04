<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Models\Request;

/**
 * Validation status of the organization of an OV / EV certificate order: GET /organizations/{id} (the ID is in the
 * order's items[].organization.id) answers validations [{category, type, status, begin, end}].
 *
 * Kept with the stored order (the "certificate" row, key "organization"). /services/updates does not report an
 * organization change, so it is read whenever the order is synced (SSLCertificates for a reported change, OrderDetails
 * for every open order a few times a day) and by the service pages when the copy is older than MAX_AGE - a page that
 * keeps being reloaded does not hit the API each time. Once the order is closed (issued, cancelled...) the last copy
 * stays.
 */
class OrganizationStatus
{
    const MAX_AGE = 600;

    /** order statuses after which the organization is no longer read */
    const FINAL = ['active', 'cancelled', 'rejected', 'revoked', 'refunded', 'expired'];

    /** @return int the organization of the order, 0 = none (DV, or not known yet) */
    public static function organizationId(array $orderData): int
    {
        foreach((array)($orderData['items'] ?? []) as $item)
        {
            if(!empty($item['organization']['id']))
            {
                return (int)$item['organization']['id'];
            }
        }

        return 0;
    }

    /** the organization as stored: status, validations, checked_at */
    public static function read($api, int $organizationId): array
    {
        $answer = $api->getOrganization($organizationId);

        return [
            'id'          => $organizationId,
            'status'      => (string)($answer['status'] ?? ''),
            'validations' => array_values(array_filter((array)($answer['validations'] ?? []), 'is_array')),
            'checked_at'  => time(),
        ];
    }

    /**
     * For the certificates sync: the organization to store with the order - read again while the order is open,
     * otherwise the copy stored before (null = none)
     */
    public static function forSync($api, array $orderData, array $kept): ?array
    {
        $organizationId = self::organizationId($orderData);
        if(!$organizationId)
        {
            return null;
        }
        $previous = isset($kept['organization']) && is_array($kept['organization']) ? $kept['organization'] : null;
        if(in_array((string)($orderData['order']['status'] ?? ''), self::FINAL, true) && $previous)
        {
            return $previous;
        }
        try
        {
            return self::read($api, $organizationId);
        }
        catch(\Throwable $e)
        {
            return $previous;
        }
    }

    /**
     * For the service pages: the stored organization, re-read when older than MAX_AGE while the order is open
     * (null = the order has no organization)
     */
    public static function forService(int $serviceId): ?array
    {
        $row = Request::where('serviceid', $serviceId)->where('name', 'certificate')->first();

        return $row ? self::refreshRow($row, self::MAX_AGE)[0] : null;
    }

    /**
     * The organization stored with the order row, read again (and stored) when older than $maxAge while the order is
     * open
     *
     * @return array [organization or null, error message ('' = none)]
     */
    protected static function refreshRow($row, int $maxAge): array
    {
        if(empty($row->request))
        {
            return [null, ''];
        }
        $stored         = json_decode((string)\decrypt((string)$row->request), true) ?: [];
        $organizationId = self::organizationId((array)($stored['orderData'] ?? []));
        if(!$organizationId)
        {
            return [null, ''];
        }
        $organization = isset($stored['organization']) && is_array($stored['organization']) ? $stored['organization'] : null;
        $open         = !in_array((string)($stored['orderData']['order']['status'] ?? ''), self::FINAL, true);
        if(!$open || $organization && time() - (int)($organization['checked_at'] ?? 0) <= $maxAge)
        {
            return [$organization, ''];
        }
        try
        {
            $organization           = self::read(CertificateService::api((int)$row->serviceid), $organizationId);
            $stored['organization'] = $organization;
            Request::where('id', $row->id)->update(['request' => \encrypt(json_encode($stored))]);

            return [$organization, ''];
        }
        catch(\Throwable $e)
        {
            return [$organization, $e->getMessage()];
        }
    }

    /**
     * The validation of the certificate's type (OV / EV) in the TLS category: ['status', 'begin', 'end'], or null
     * when the organization has none yet
     */
    public static function validation(?array $organization, string $type): ?array
    {
        foreach((array)($organization['validations'] ?? []) as $validation)
        {
            if(strtoupper((string)($validation['type'] ?? '')) === strtoupper($type) && strtolower((string)($validation['category'] ?? 'tls')) === 'tls')
            {
                return ['status' => strtolower((string)($validation['status'] ?? '')), 'begin' => $validation['begin'] ?? null, 'end' => $validation['end'] ?? null];
            }
        }

        return null;
    }

    /** completed / failed / pending: how a validation status is shown */
    public static function tone(string $status): string
    {
        $status = strtolower($status);
        if(in_array($status, ['approved', 'active', 'completed', 'complete', 'valid', 'validated', 'verified'], true))
        {
            return 'completed';
        }
        if(in_array($status, ['rejected', 'failed', 'declined', 'expired', 'revoked', 'cancelled', 'canceled'], true))
        {
            return 'failed';
        }

        return 'pending';
    }
}
