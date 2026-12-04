<?php

namespace Tests\Unit\Migration;

use TSSGGSModule\App\Migration\Readers\TssReader;
use PHPUnit\Framework\TestCase;

/** SUB-10: a legacy TheSSLStore subscription is migrated as AIS or ACME by its product, not by its install method */
class TssSubscriptionKindTest extends TestCase
{
    public function testPlanAndAutomateOnAcmeStaysAis(): void
    {
        // the gateway lists it under /certificates/ais with installation_method acme; /certificates/caas does not know it
        $this->assertSame('ais', TssReader::subscriptionKind('rapidssl_automate', 'acme'));
        $this->assertSame('ais', TssReader::subscriptionKind('geotrust_wc_automate', 'ACME'));
    }

    public function testPlanAndAutomateOnAutoInstallIsAis(): void
    {
        $this->assertSame('ais', TssReader::subscriptionKind('rapidssl_automate', 'autoinstallssl'));
        $this->assertSame('ais', TssReader::subscriptionKind('rapidssl_automate', ''));
    }

    public function testCaasIsAcmeWhateverTheMethod(): void
    {
        $this->assertSame('acme', TssReader::subscriptionKind('sectigo_caas_dv', 'acme'));
        $this->assertSame('acme', TssReader::subscriptionKind('positivessl_caas_dv', ''));
    }

    public function testUnknownProductFollowsTheMethod(): void
    {
        $this->assertSame('acme', TssReader::subscriptionKind('some_new_caas', 'acme'));
        $this->assertSame('ais', TssReader::subscriptionKind('some_new_automate', 'autoinstallssl'));
    }
}
