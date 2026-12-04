<?php

namespace Tests\Unit\Products;

use TSSGGSModule\App\Libs\Products\ProductCatalog;
use PHPUnit\Framework\TestCase;

/** X9-1: TheSSLStore X9 PKI is sold as single domain until TheSSLStore accepts SANs; GoGetSSL's X9 PKI keeps them */
class SingleDomainTest extends TestCase
{
    private function x9(string $id): array
    {
        return [
            'id'     => $id,
            'san'    => ['max' => 250, 'min' => 0, 'included' => ['single' => 0, 'wildcard' => 0], 'ip_allowed' => true, 'single_allowed' => true, 'wildcard_allowed' => false],
            'prices' => [['term' => 12, 'base' => ['single' => ['selling' => 349]], 'san' => ['single' => ['selling' => 349]]]],
        ];
    }

    public function testTheSslStoreX9HasNoSans(): void
    {
        $raw = ProductCatalog::adjustRemote('TSS', 'x9_pki', $this->x9('x9_pki'));

        $this->assertFalse($raw['san']['single_allowed']);
        $this->assertFalse($raw['san']['wildcard_allowed']);
        $this->assertSame(0, $raw['san']['max']);
        $this->assertArrayNotHasKey('san', $raw['prices'][0]);
        $this->assertSame(349, $raw['prices'][0]['base']['single']['selling']);
    }

    public function testOtherProductsUnchanged(): void
    {
        $this->assertSame($this->x9('192'), ProductCatalog::adjustRemote('GGS', '192', $this->x9('192')));
        $this->assertSame($this->x9('x9_pki'), ProductCatalog::adjustRemote('GGS', 'x9_pki', $this->x9('x9_pki')));
    }
}
