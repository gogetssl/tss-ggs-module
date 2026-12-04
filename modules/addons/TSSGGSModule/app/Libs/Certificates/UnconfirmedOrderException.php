<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Libs\Gateway\GatewayException;

/**
 * An order request got no answer (M-30): it may have been placed and paid. The service is marked (UnconfirmedOrder)
 * and no new order is sent for it until the status sync finds the order or an administrator clears the mark.
 */
class UnconfirmedOrderException extends GatewayException
{
}
