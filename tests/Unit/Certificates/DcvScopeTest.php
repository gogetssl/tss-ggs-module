<?php

namespace Tests\Unit\Certificates;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Certificates\DcvScope;

/** GW-010: DCV scope only for TheSSLStore DigiCert products, only a chosen known value is sent */
class DcvScopeTest extends TestCase
{
    public function testOfferedForDigiCertOnly(): void
    {
        $this->assertTrue(DcvScope::offeredFor(['vendor' => 'DIGICERT']));
        $this->assertTrue(DcvScope::offeredFor(['vendor' => 'DigiCert']));
        $this->assertFalse(DcvScope::offeredFor(['vendor' => 'SECTIGO']));
        $this->assertFalse(DcvScope::offeredFor([]));
    }

    public function testOnlyAChosenKnownValueIsSent(): void
    {
        $this->assertSame('base_domain', DcvScope::forOrder(true, 'base_domain'));
        $this->assertSame('fqdn', DcvScope::forOrder(true, ' FQDN '));
        $this->assertNull(DcvScope::forOrder(true, ''));
        $this->assertNull(DcvScope::forOrder(true, 'subdomain'));
        $this->assertNull(DcvScope::forOrder(false, 'fqdn'));
    }

    public function testRequestedScopeOfTheStoredRequest(): void
    {
        $this->assertSame('fqdn', DcvScope::requested(['dcv_scope' => 'fqdn']));
        $this->assertSame('', DcvScope::requested(['dcv_scope' => 'other']));
        $this->assertSame('', DcvScope::requested([]));
    }
}
