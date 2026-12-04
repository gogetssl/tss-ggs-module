<?php

namespace Tests\Unit\ProductLines;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\ProductLines\GatewayOrderService;

/** GW-017: the courier tracking link of a shipped token, as the gateway sends it since 2026-12-04 */
class TrackingUrlTest extends TestCase
{
    public function testLinkFromTheShippingObject(): void
    {
        $item = ['provisioning' => ['method' => 'ship_token', 'shipping' => ['id' => 'STANDARD', 'tracking_url' => 'https://www.fedex.com/apps/fedextrack/?tracknumbers=123456789012']]];

        $this->assertSame('https://www.fedex.com/apps/fedextrack/?tracknumbers=123456789012', GatewayOrderService::trackingUrl($item));
    }

    public function testNoLinkYet(): void
    {
        // before shipping: "shipping" was only the method name
        $this->assertSame('', GatewayOrderService::trackingUrl(['provisioning' => ['method' => 'ship_token', 'shipping' => 'STANDARD']]));
        $this->assertSame('', GatewayOrderService::trackingUrl(['provisioning' => ['method' => 'hsm']]));
        $this->assertSame('', GatewayOrderService::trackingUrl([]));
    }

    public function testOnlyWebLinks(): void
    {
        $this->assertSame('', GatewayOrderService::trackingUrl(['provisioning' => ['shipping' => ['tracking_url' => 'javascript:alert(1)']]]));
        $this->assertSame('', GatewayOrderService::trackingUrl(['provisioning' => ['shipping' => ['tracking_url' => 'https://x.tld/"><script>']]]));
    }
}
