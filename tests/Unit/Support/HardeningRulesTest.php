<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\TestCase;

/** Smaller hardening rules of the review 2.14.0 (items 30, 32, 35, 36, 39, 40) */
class HardeningRulesTest extends TestCase
{
    protected static function source(string $path): string
    {
        return (string)file_get_contents(dirname(__DIR__, 3) . '/' . $path);
    }

    /** actions that ask the vendor or make a key on the server only answer the module's own page (item 30) */
    public function testServerWorkNeedsTheToken(): void
    {
        $parts = 'modules/servers/TSSGGSModule/app/Client/Parts/';
        foreach(['SslConfigurationActions.php' => 'getApproverEmailsJSON', 'SslReissueActions.php' => 'generateCSRJSON',
                 'AcmeActions.php' => 'checkCertificateDetailsJSON', 'AisActions.php' => 'refreshAisDetailsJSON'] as $file => $action)
        {
            $this->assertMatchesRegularExpression('/function ' . $action . '\([^)]*\)\s*\{\s*(\/\/[^\n]*\n\s*)?\$this->requireCsrfToken\(\);/', self::source($parts . $file), $action);
        }
        foreach(['modules/servers/TSSGGSModule/templates/client/configuressl/SSLStepOne.tpl', 'modules/servers/TSSGGSModule/templates/client/pages/reissue_step1.tpl'] as $tpl)
        {
            $this->assertStringContainsString("token: (typeof csrfToken !== 'undefined' ? csrfToken : '{\$csrfToken}')", self::source($tpl), $tpl);
        }
    }

    /** the webhook ignores an event it has no use for before it loads WHMCS (item 32) */
    public function testWebhookChecksBeforeWhmcs(): void
    {
        $webhook = self::source('modules/addons/TSSGGSModule/webhook.php');
        $this->assertLessThan(strpos($webhook, "'init.php'"), strpos($webhook, "['CERTIFICATE_ISSUED', 'DOMAIN_VALIDATED']"));
    }

    /** error boxes show text, never markup; vendor links are web addresses only (item 35) */
    public function testClientPagesShowTextAndWebLinks(): void
    {
        foreach(glob(dirname(__DIR__, 3) . '/modules/servers/TSSGGSModule/templates/client/pages/*.tpl') as $tpl)
        {
            $this->assertDoesNotMatchRegularExpression('/role="alert"><\/div>\'\)\.html\(/', (string)file_get_contents($tpl), basename($tpl));
        }
        $this->assertStringContainsString("preg_match('~^https?://~i', (string)(\$mark['logo_url'] ?? ''))", self::source('modules/addons/TSSGGSModule/app/Libs/ProductLines/MarkCertificateService.php'));
        $this->assertStringContainsString('$webLink($autoinstall[\'login_sso_link\'])', self::source('modules/addons/TSSGGSModule/app/Libs/Subscriptions/AisHelpers.php'));
    }

    /** the cPanel domain cache can not be found from the host and the user name (item 36) */
    public function testCpanelCacheNameIsKeyed(): void
    {
        $cpanel = self::source('modules/addons/TSSGGSModule/app/Libs/AutoInstall/Cpanel.php');
        $this->assertStringContainsString("hash_hmac('sha256', strtolower(\$host . '|' . \$username), \$secret)", $cpanel);
        $this->assertStringNotContainsString("md5(strtolower(\$host . '|' . \$username))", $cpanel);
    }

    /** releases name their minimums: PHP 8.1, WHMCS 8.6 (item 39; build/ is not in every test copy) */
    public function testReleaseMinimums(): void
    {
        $file = dirname(__DIR__, 3) . '/build/release-config.json';
        if(!is_file($file))
        {
            $this->markTestSkipped('build/ is not part of this copy');
        }
        $config = json_decode((string)file_get_contents($file), true);
        $this->assertSame('8.1', $config['min_php']);
        $this->assertSame('8.6', $config['min_whmcs']);
    }

    /** installed files are never world-writable (item 40) */
    public function testInstalledFileModes(): void
    {
        $installer = self::source('modules/addons/TSSGGSModule/app/Libs/Update/Installer.php');
        $this->assertStringContainsString('($dir & 0775) | 0700', $installer);
        $this->assertStringContainsString('$dir & 0664', $installer);
    }
}
