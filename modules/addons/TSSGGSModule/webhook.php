<?php

/**
 * Instant updates from GoGetSSL (App\Libs\Certificates\InstantUpdates): the GoGetSSL webhook service posts an event
 * here when a certificate is issued or a domain validated. Public by design, and the events are unsigned: an event
 * only names an order, which is then read from the gateway with the module's own credentials - nothing in it is
 * stored or trusted. Only orders of this WHMCS that still wait are read, each at most once in 30 seconds.
 *
 *   PING   (the gateway checks the address when the webhooks are turned on): answered with the same challenge
 *   other  answered 2xx at once, then the order is read
 */

if(($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')
{
    http_response_code(405);
    header('Allow: POST');
    exit;
}

header('Content-Type: application/json');
header('Cache-Control: no-store');

$raw   = (string)file_get_contents('php://input', false, null, 0, 65536);
$event = json_decode($raw, true);
if(!is_array($event) || !isset($event['event']) || !is_string($event['event']))
{
    http_response_code(400);
    echo '{"ok":false}';
    exit;
}

if($event['event'] === 'PING')
{
    $challenge = isset($event['challenge']) && is_scalar($event['challenge']) ? substr((string)$event['challenge'], 0, 256) : '';
    echo json_encode(['challenge' => $challenge]);
    exit;
}

// the sender waits for nobody: answer first, read the order after
echo '{"ok":true}';

// an event the module would ignore anyway ends here, before WHMCS is loaded (the same checks as
// InstantUpdates::receive: its EVENTS, TLS only, a numeric order or item ID)
$moduleWebhookIds = array_filter([$event['item_id'] ?? null, $event['order_id'] ?? null], function($id) {
    return is_scalar($id) && ctype_digit((string)$id) && (int)$id > 0;
});
if(!in_array($event['event'], ['CERTIFICATE_ISSUED', 'DOMAIN_VALIDATED'], true) || (isset($event['category']) && $event['category'] !== 'tls') || !$moduleWebhookIds)
{
    exit;
}
ignore_user_abort(true);
if(function_exists('fastcgi_finish_request'))
{
    fastcgi_finish_request();
}
else
{
    @ob_end_flush();
    flush();
}

try
{
    require_once dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'init.php';
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Kernel' . DIRECTORY_SEPARATOR . 'Boot.php';

    // the module must be active in WHMCS
    if(\WHMCS\Database\Capsule::table('tbladdonmodules')->where('module', 'TSSGGSModule')->where('setting', 'version')->exists())
    {
        \TSSGGSModule\App\Libs\Certificates\InstantUpdates::receive($event);
    }
}
catch(\Throwable $e)
{
    // nobody to tell: the order status sync reads the order anyway
}
