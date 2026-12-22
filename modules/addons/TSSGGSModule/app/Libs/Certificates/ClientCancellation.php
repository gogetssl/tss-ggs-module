<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Libs\Support\ClientText;
use TSSGGSModule\App\Libs\Support\GeneralSettings;

/**
 * How a client cancels a certificate or a subscription: at the vendor at once (setting clientCancelsAtOnce, the default), or
 * with the WHMCS cancellation request, which the administrator or the WHMCS cron carries out as a termination.
 */
class ClientCancellation
{
    public static function atOnce(): bool
    {
        return GeneralSettings::enabled('clientCancelsAtOnce');
    }

    /** @throws \Exception when clients have to send a cancellation request */
    public static function requireAtOnce(): void
    {
        if(!self::atOnce())
        {
            throw new \Exception(ClientText::get('cancelByRequest', 'This service is cancelled with a cancellation request. Please send one from the page of the service.'));
        }
    }

    /**
     * Template variables of the Cancel button: byRequest (a link instead of the button), url of the WHMCS request page
     * ('' when WHMCS does not let clients send such requests: no button at all)
     */
    public static function button(int $serviceId): array
    {
        $requests = in_array(strtolower((string)\WHMCS\Config\Setting::getValue('ShowCancellationButton')), ['on', '1'], true);

        return ['byRequest' => !self::atOnce(), 'url' => $requests ? 'clientarea.php?action=cancel&id=' . $serviceId : ''];
    }
}
