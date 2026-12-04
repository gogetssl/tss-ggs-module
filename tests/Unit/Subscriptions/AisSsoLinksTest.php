<?php

namespace Tests\Unit\Subscriptions;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Subscriptions\AisHelpers;

/** AIS sign-in links: asked through GET /certificates/ais/{item}/sso-link while missing (TheSSLStore gives them only there) */
class AisSsoLinksTest extends TestCase
{
    private function subscription(array $fields = []): \stdClass
    {
        return (object)array_merge([
            'ais_item_id'     => 458688,
            'status'          => 'active',
            'install_method'  => AisHelpers::METHOD_AUTOINSTALL,
            'login_sso_link'  => '',
            'manage_sso_link' => '',
        ], $fields);
    }

    public function testAskedWhileALinkIsMissing(): void
    {
        $this->assertTrue(AisHelpers::needsSsoLinks($this->subscription()));
        $this->assertTrue(AisHelpers::needsSsoLinks($this->subscription(['status' => 'pending'])));
        $this->assertTrue(AisHelpers::needsSsoLinks($this->subscription(['login_sso_link' => 'https://a.tld/login/x'])));
        $this->assertFalse(AisHelpers::needsSsoLinks($this->subscription(['login_sso_link' => 'https://a.tld/login/x', 'manage_sso_link' => 'https://a.tld/manage/x'])));
    }

    public function testNotAskedWithoutAnOpenAutoInstallSubscription(): void
    {
        $this->assertFalse(AisHelpers::needsSsoLinks(null));
        $this->assertFalse(AisHelpers::needsSsoLinks($this->subscription(['ais_item_id' => 0])));
        $this->assertFalse(AisHelpers::needsSsoLinks($this->subscription(['install_method' => AisHelpers::METHOD_ACME])));
        $this->assertFalse(AisHelpers::needsSsoLinks($this->subscription(['status' => 'cancelled'])));
    }

    public function testOnlyWebLinksAreTaken(): void
    {
        $this->assertSame(
            ['login_sso_link' => 'https://sandbox.autoinstallssl.app/login/abc', 'manage_sso_link' => 'https://sandbox.autoinstallssl.app/enrollment/manage-autoinstall-ssl/abc'],
            AisHelpers::ssoLinksFrom(['login_sso_link' => ' https://sandbox.autoinstallssl.app/login/abc ', 'manage_sso_link' => 'https://sandbox.autoinstallssl.app/enrollment/manage-autoinstall-ssl/abc'])
        );
        $this->assertSame([], AisHelpers::ssoLinksFrom(['login_sso_link' => null, 'manage_sso_link' => '']));
        $this->assertSame([], AisHelpers::ssoLinksFrom(['login_sso_link' => 'javascript:alert(1)']));
        $this->assertSame([], AisHelpers::ssoLinksFrom([]));
    }
}
