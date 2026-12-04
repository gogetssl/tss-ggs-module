<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Libs\Support\GeneralSettings;
use TSSGGSModule\App\Models\RemoteProduct;

/**
 * DCV scope (GW-010): what DigiCert validates for each name of the order - the base domain (the validation then
 * covers every name under it) or exactly the name ordered. Single-domain TheSSLStore DigiCert products only (sent as
 * dcv_scope on POST / PUT /certificates/tls, TheSSLStore CertificateDCVScope); not sent = DigiCert's account default,
 * as before. TheSSLStore takes the scope only on DigiCert-family products without SAN support (its IsSanEnable false,
 * no "san" block in the catalogue) and refuses it on every product with SANs, FLEX included (gateway team, 2026-12-04).
 * Sectigo products and GoGetSSL take no scope: no choice is offered there. The choice is shown only while the
 * administrator has switched it on (Settings > SSL Certificates > Ordering, "dcvScopeChoice", off by default).
 */
class DcvScope
{
    const BASE_DOMAIN = 'base_domain';
    const FQDN        = 'fqdn';
    const VALUES      = [self::BASE_DOMAIN, self::FQDN];

    /** the client chooses the scope: the setting is on and the product supports() it */
    public static function offered(string $provider, string $productId): bool
    {
        return GeneralSettings::enabled('dcvScopeChoice') && self::supports($provider, $productId);
    }

    /** a single-domain TheSSLStore DigiCert product (any validation level) */
    public static function supports(string $provider, string $productId): bool
    {
        if(strtoupper($provider) !== 'TSS' || $productId === '')
        {
            return false;
        }
        $remote = RemoteProduct::where('vendor', 'TSS')->where('remoteId', $productId)->first();

        return $remote !== null && self::offeredFor((array)$remote->rawData);
    }

    /**
     * The catalogue entry of a TheSSLStore product: DigiCert, and no SAN support at all - no "san" block. A block that
     * only says max 0 (a product the module sells as single domain although the vendor takes SANs) does not count.
     */
    public static function offeredFor(array $raw): bool
    {
        return strtoupper((string)($raw['vendor'] ?? '')) === 'DIGICERT' && empty($raw['san']);
    }

    /** the value the order carries: null (account default) unless offered and one of VALUES was chosen */
    public static function forOrder(bool $offered, $chosen): ?string
    {
        $chosen = strtolower(trim((string)$chosen));

        return $offered && in_array($chosen, self::VALUES, true) ? $chosen : null;
    }

    /**
     * The scope shown with an order: the requested one; 'default' when none was chosen while the choice is offered;
     * '' (not shown) for other products, or when the choice is off and none was requested
     */
    public static function shown(array $request, bool $supported, bool $enabled): string
    {
        if(!$supported)
        {
            return '';
        }
        $requested = self::requested($request);

        return $requested !== '' ? $requested : ($enabled ? 'default' : '');
    }

    /** the requested scope of an order (the stored request): '' = none chosen (account default) */
    public static function requested(array $request): string
    {
        $scope = strtolower((string)($request['dcv_scope'] ?? ''));

        return in_array($scope, self::VALUES, true) ? $scope : '';
    }
}
