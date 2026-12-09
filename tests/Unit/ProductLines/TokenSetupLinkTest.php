<?php

namespace Tests\Unit\ProductLines;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\ProductLines\CodeSigningService;

/** GW-017: set-up page of a shipped code signing token (no vendor API has one, the DigiCert guide is the fallback) */
class TokenSetupLinkTest extends TestCase
{
    public function testVendorLinkOfAMigratedOrderWins(): void
    {
        $this->assertSame('https://vendor.example/setup', CodeSigningService::tokenSetupLink(1, ['method' => 'ship-token', 'tokenSetupLink' => 'https://vendor.example/setup']));
    }

    public function testNoLinkWithoutAShippedToken(): void
    {
        $this->assertSame('', CodeSigningService::tokenSetupLink(1, ['method' => 'existing-token']));
        $this->assertSame('', CodeSigningService::tokenSetupLink(1, ['method' => 'hsm']));
        $this->assertSame('', CodeSigningService::tokenSetupLink(1, []));
    }
}
