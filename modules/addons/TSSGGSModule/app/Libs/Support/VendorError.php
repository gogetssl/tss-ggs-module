<?php

namespace TSSGGSModule\App\Libs\Support;

/**
 * Errors of the reseller's own vendor account (no credit, wrong or missing API credentials, a feature not enabled
 * for the account) mean nothing to the client and should not be shown to them. The client gets a neutral text,
 * the full error goes to the service log and the WHMCS activity log for the admin.
 * Normal order errors (a wrong domain, a CSR problem, a missing field) stay as they are: the client can fix them.
 */
class VendorError
{
    /** lower-case parts of messages that come from the reseller's account, not from what the client entered */
    const ACCOUNT_PATTERNS = [
        'not enough credit', 'insufficient funds', 'insufficient balance', 'low balance', 'not enough balance',
        'tss-9070', 'authentication not enabled', 'token authentication',
        'unauthorized', 'unauthenticated', 'http 401', 'http 403', 'status 401', 'status 403',
        'invalid api', 'invalid partner', 'invalid auth', 'api key', 'credentials', 'not configured',
        'access denied', 'permission denied', 'account is suspended', 'account suspended', 'account is disabled',
    ];

    public static function isAccountError(string $message): bool
    {
        $lower = strtolower($message);
        foreach(self::ACCOUNT_PATTERNS as $pattern)
        {
            if(strpos($lower, $pattern) !== false)
            {
                return true;
            }
        }

        return false;
    }

    /**
     * The text the client may see for a failed vendor call; an account error is logged for the admin first.
     */
    public static function forClient(string $message, int $serviceId = 0, int $userId = 0, string $context = 'Order'): string
    {
        if(!self::isAccountError($message))
        {
            return $message;
        }

        try
        {
            \logActivity('TSSGGS: ' . $context . ' for service #' . $serviceId . ' failed at the vendor account: ' . $message, $userId);
            if($serviceId)
            {
                \TSSGGSModule\App\Libs\Certificates\CertificateService::event($serviceId, 'error', '[' . $context . '] ' . $message, $userId);
            }
        }
        catch(\Throwable $e)
        {
        }

        return ClientText::get('vendorAccountError', 'The order could not be placed right now. Our team has been notified and will contact you; please try again later.');
    }
}
