<?php

namespace Tests\Unit\Certificates;

use TSSGGSModule\App\Libs\AutoInstall\AutoInstallHelpers;
use TSSGGSModule\App\Libs\Certificates\CertificateBundle;
use PHPUnit\Framework\TestCase;

/**
 * DV-33: both vendors' files end with the self-signed root. The CA bundle (dialog, downloads, e-mail, AutoInstall)
 * carries the intermediates only: browsers already have the root.
 */
class CaBundleRootTest extends TestCase
{
    private static function cert(array $dn, $key, $issuerCert, $issuerKey, bool $ca): string
    {
        $config = ['digest_alg' => 'sha256', 'x509_extensions' => $ca ? 'v3_ca' : 'usr_cert', 'config' => self::config()];
        $csr    = openssl_csr_new($dn, $key, $config);
        $x509   = openssl_csr_sign($csr, $issuerCert, $issuerKey ?: $key, 30, $config, random_int(1, PHP_INT_MAX));
        openssl_x509_export($x509, $pem);

        return $pem;
    }

    private static function config(): string
    {
        $file = sys_get_temp_dir() . '/tssggs-ca-test.cnf';
        file_put_contents($file, "[req]\ndistinguished_name=dn\n[dn]\n[v3_ca]\nbasicConstraints=critical,CA:TRUE\n[usr_cert]\nbasicConstraints=CA:FALSE\nsubjectAltName=DNS:www.example.com\n");

        return $file;
    }

    public function testRootIsLeftOutOfTheBundle(): void
    {
        if(!function_exists('openssl_csr_new'))
        {
            $this->markTestSkipped('openssl extension missing');
        }
        $rootKey  = openssl_pkey_new(['private_key_bits' => 2048, 'config' => self::config()]);
        $interKey = openssl_pkey_new(['private_key_bits' => 2048, 'config' => self::config()]);
        $leafKey  = openssl_pkey_new(['private_key_bits' => 2048, 'config' => self::config()]);

        $root  = self::cert(['commonName' => 'Test Root'], $rootKey, null, null, true);
        $inter = self::cert(['commonName' => 'Test Intermediate'], $interKey, $root, $rootKey, true);
        $leaf  = self::cert(['commonName' => 'www.example.com'], $leafKey, $inter, $interKey, false);

        $files = ['files' => [['name' => '123.crt', 'content' => $leaf], ['name' => 'Intermediate.crt', 'content' => $inter], ['name' => 'Root.crt', 'content' => $root]]];
        $out   = AutoInstallHelpers::extractCertificate($files, 'www.example.com');

        $ca = CertificateBundle::splitPem($out['ca']);
        $this->assertCount(1, $ca);
        $this->assertSame('Test Intermediate', openssl_x509_parse($ca[0])['subject']['CN']);

        $bundle = new CertificateBundle($out['crt'], $out['ca'], 'www.example.com');
        $this->assertStringNotContainsString(trim(preg_replace('/-----[^-]+-----|\s+/', '', $root)), preg_replace('/\s+/', '', $bundle->get('nginx')['content']));
        $this->assertCount(2, CertificateBundle::splitPem($bundle->get('fullchain')['content']));
    }
}
