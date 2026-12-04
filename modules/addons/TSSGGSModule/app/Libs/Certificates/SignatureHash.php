<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Models\RemoteProduct;

/**
 * Signature hash of a new TLS order (M-15): the client chooses SHA-256 or SHA-384 only for TheSSLStore's DigiCert
 * OV / EV products - the one case where the choice reaches the certificate (TheSSLStore sandbox 2026-11-15: DigiCert
 * DV always signs SHA-256, Sectigo has its own values, GoGetSSL's gateway ignores the field). Every other product
 * shows no choice and the order carries no signature_hash, as before. An ECC key gets SHA-384 from the CA anyway, so
 * no value is sent with it. Reissues do not take the field.
 */
class SignatureHash
{
    const DEFAULT = 'sha256';
    const VALUES  = ['sha256', 'sha384'];

    /** the client may choose: TheSSLStore, DigiCert, OV or EV */
    public static function offered(string $provider, string $productId): bool
    {
        if(strtoupper($provider) !== 'TSS' || $productId === '')
        {
            return false;
        }
        $remote = RemoteProduct::where('vendor', 'TSS')->where('remoteId', $productId)->first();

        return $remote !== null && self::offeredFor((array)$remote->rawData, (string)$remote->validation);
    }

    /** the catalogue entry of a TheSSLStore product: DigiCert and OV / EV */
    public static function offeredFor(array $raw, string $validation): bool
    {
        return strtoupper((string)($raw['vendor'] ?? '')) === 'DIGICERT' && in_array(strtoupper($validation), ['OV', 'EV'], true);
    }

    /**
     * The value the order carries: null (vendor default, SHA-256) unless the choice is offered, the client chose
     * SHA-384 and the CSR has an RSA key
     */
    public static function forOrder(bool $offered, $chosen, string $csr): ?string
    {
        $chosen = strtolower(trim((string)$chosen));
        if(!$offered || $chosen !== 'sha384' || self::isEcc($csr))
        {
            return null;
        }

        return $chosen;
    }

    /**
     * The hash shown in the order details: the issued certificate's own signature algorithm (any product); before
     * issuance only where the client could choose - the requested value, SHA-384 with an ECC key, else SHA-256.
     * '' = not shown.
     */
    public static function label(array $request, string $certificate, bool $offered): string
    {
        if(trim($certificate) !== '')
        {
            $parsed = @openssl_x509_parse($certificate);
            $type   = is_array($parsed) ? (string)($parsed['signatureTypeLN'] ?? $parsed['signatureTypeSN'] ?? '') : '';

            return self::fromAlgorithm($type);
        }
        if(!$offered)
        {
            return '';
        }
        $requested = strtolower((string)($request['signature_hash'] ?? ''));
        if($requested === 'sha384' || self::isEcc((string)($request['csr'] ?? '')))
        {
            return 'SHA-384';
        }

        return 'SHA-256';
    }

    /** "sha384WithRSAEncryption", "ecdsa-with-SHA384", "RSA-SHA256" ... as SHA-384 / SHA-256; '' when unknown */
    public static function fromAlgorithm(string $algorithm): string
    {
        return preg_match('/sha-?(1|224|256|384|512)/i', $algorithm, $m) ? 'SHA-' . ($m[1] === '1' ? '1' : $m[1]) : '';
    }

    public static function isEcc(string $csr): bool
    {
        $key     = @openssl_csr_get_public_key(trim($csr));
        $details = $key ? openssl_pkey_get_details($key) : false;

        return is_array($details) && ($details['type'] ?? null) === OPENSSL_KEYTYPE_EC;
    }
}
