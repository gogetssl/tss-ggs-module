<?php

namespace Tests\Unit\Certificates;

use TSSGGSModule\App\Libs\Certificates\SignatureHash;
use PHPUnit\Framework\TestCase;

/** M-15: SHA-384 only for TheSSLStore DigiCert OV / EV, never for anything else, never with an ECC key */
class SignatureHashTest extends TestCase
{
    private function csr(array $key): string
    {
        $pkey = openssl_pkey_new($key);
        $csr  = openssl_csr_new(['commonName' => 'domain.tld'], $pkey, ['digest_alg' => 'sha256']);
        openssl_csr_export($csr, $pem);

        return $pem;
    }

    public function testOnlyDigiCertOvEv(): void
    {
        $this->assertTrue(SignatureHash::offeredFor(['vendor' => 'DIGICERT'], 'OV'));
        $this->assertTrue(SignatureHash::offeredFor(['vendor' => 'DigiCert'], 'ev'));
        $this->assertFalse(SignatureHash::offeredFor(['vendor' => 'DIGICERT'], 'DV'));
        $this->assertFalse(SignatureHash::offeredFor(['vendor' => 'SECTIGO'], 'OV'));
        $this->assertFalse(SignatureHash::offeredFor([], 'EV'));
    }

    public function testOrderValue(): void
    {
        $rsa = $this->csr(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        $this->assertSame('sha384', SignatureHash::forOrder(true, 'SHA384', $rsa));
        $this->assertNull(SignatureHash::forOrder(true, 'sha256', $rsa));
        $this->assertNull(SignatureHash::forOrder(true, 'sha512', $rsa));
        $this->assertNull(SignatureHash::forOrder(true, '', $rsa));
        $this->assertNull(SignatureHash::forOrder(false, 'sha384', $rsa));
    }

    public function testEccKeyGetsNoValue(): void
    {
        $ecc = $this->csr(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);

        $this->assertTrue(SignatureHash::isEcc($ecc));
        $this->assertNull(SignatureHash::forOrder(true, 'sha384', $ecc));
    }
}
