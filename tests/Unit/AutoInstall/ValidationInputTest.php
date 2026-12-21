<?php

namespace Tests\Unit\AutoInstall;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\AutoInstall\AutoInstallHelpers;
use TSSGGSModule\App\Libs\AutoInstall\Cpanel;

/** What the vendor's answer may write into the client's cPanel (review 2.14.0, item 14) */
class ValidationInputTest extends TestCase
{
    private static function dns(string $name, array $validation): ?array
    {
        return AutoInstallHelpers::parseDnsValidation(['name' => $name, 'validation' => $validation]);
    }

    public function testValidationRecordsAreAccepted(): void
    {
        $this->assertSame(['name' => '_abc.example.com.', 'type' => 'CNAME', 'value' => 'abc.sectigo.com.'],
            self::dns('example.com', ['name' => '_abc', 'type' => 'CNAME', 'target' => 'abc.sectigo.com.']));
        $this->assertSame(['name' => 'example.com.', 'type' => 'TXT', 'value' => 'token123'],
            self::dns('*.example.com', ['value' => 'example.com. IN TXT "token123"']));
        $this->assertSame(['name' => '_dnsauth.www.example.com.', 'type' => 'TXT', 'value' => 'x-1'],
            self::dns('www.example.com', ['name' => '_dnsauth', 'type' => 'TXT', 'target' => 'x-1']));
    }

    public function testOtherRecordsAreRefused(): void
    {
        // a CNAME on the site itself or on www would take the site down
        $this->assertNull(self::dns('example.com', ['name' => 'example.com', 'type' => 'CNAME', 'target' => 'evil.test.']));
        $this->assertNull(self::dns('example.com', ['name' => 'www', 'type' => 'CNAME', 'target' => 'evil.test.']));
        $this->assertNull(self::dns('example.com', ['name' => 'mail', 'type' => 'TXT', 'target' => 'v=spf1 -all']));
        $this->assertNull(self::dns('example.com', ['name' => '_abc', 'type' => 'CNAME', 'target' => 'evil.test/x']));
        $this->assertNull(self::dns('example.com', ['name' => '_abc', 'type' => 'TXT', 'target' => "a\"b"]));
        $this->assertNull(self::dns('example.com', ['name' => '_abc', 'type' => 'TXT', 'target' => str_repeat('a', 256)]));
    }

    public function testOnlyValidationFilesAreWritten(): void
    {
        $dir = '/home/user/public_html/.well-known/pki-validation/';
        $this->assertTrue(Cpanel::isValidationFile($dir, 'ABCDEF0123456789.txt'));
        $this->assertTrue(Cpanel::isValidationFile($dir, 'fileauth_x-1.txt'));
        $this->assertFalse(Cpanel::isValidationFile($dir, '../../index.php'));
        $this->assertFalse(Cpanel::isValidationFile($dir, '.htaccess'));
        $this->assertFalse(Cpanel::isValidationFile($dir, 'a.php'));
        $this->assertFalse(Cpanel::isValidationFile('/home/user/public_html/', 'a.txt'));
        $this->assertFalse(Cpanel::isValidationFile('/home/user/../x/.well-known/pki-validation/', 'a.txt'));
    }
}
