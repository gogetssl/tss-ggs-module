<?php

// only through WHMCS: a direct request gets nothing (no output, no error with the server path)
if(!defined('WHMCS'))
{
    http_response_code(403);
    exit;
}

$hookManager->register(
    function($args) {
        // a deleted service leaves nothing of the module behind that belongs only to it: the logo of a mark certificate
        try
        {
            \TSSGGSModule\App\Libs\ProductLines\MarkLogos::delete((int)($args['serviceid'] ?? 0));
        }
        catch(\Throwable $e)
        {
            // never stop WHMCS from deleting the service
        }
    }
);
