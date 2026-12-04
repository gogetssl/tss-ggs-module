<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Models\RemoteProduct;

/**
 * DCV scope (GW-010): what DigiCert validates for each name of the order - the base domain (the validation then
 * covers every name under it) or exactly the name ordered. TheSSLStore DigiCert products only (sent as dcv_scope on
 * POST / PUT /certificates/tls, TheSSLStore CertificateDCVScope); not sent = DigiCert's account default, as before.
 * Sectigo products and GoGetSSL take no scope: no choice is offered there.
 */
class DcvScope
{
    const BASE_DOMAIN = 'base_domain';
    const FQDN        = 'fqdn';
    const VALUES      = [self::BASE_DOMAIN, self::FQDN];

    /** the client chooses the scope: a TheSSLStore DigiCert product (any validation level) */
    public static function offered(string $provider, string $productId): bool
    {
        if(strtoupper($provider) !== 'TSS' || $productId === '')
        {
            return false;
        }
        $remote = RemoteProduct::where('vendor', 'TSS')->where('remoteId', $productId)->first();

        return $remote !== null && self::offeredFor((array)$remote->rawData);
    }

    /** the catalogue entry of a TheSSLStore product: DigiCert */
    public static function offeredFor(array $raw): bool
    {
        return strtoupper((string)($raw['vendor'] ?? '')) === 'DIGICERT';
    }

    /** the value the order carries: null (account default) unless offered and one of VALUES was chosen */
    public static function forOrder(bool $offered, $chosen): ?string
    {
        $chosen = strtolower(trim((string)$chosen));

        return $offered && in_array($chosen, self::VALUES, true) ? $chosen : null;
    }

    /** the requested scope of an order (the stored request): '' = none chosen (account default) */
    public static function requested(array $request): string
    {
        $scope = strtolower((string)($request['dcv_scope'] ?? ''));

        return in_array($scope, self::VALUES, true) ? $scope : '';
    }
}
