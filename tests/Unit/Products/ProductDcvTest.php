<?php

namespace Tests\Unit\Products;

use TSSGGSModule\App\Libs\Products\ProductDcv;
use PHPUnit\Framework\TestCase;

/** The current validation methods of the product list win over the list saved at import (DV-34) */
class ProductDcvTest extends TestCase
{
    public function testCurrentListWins(): void
    {
        $this->assertSame('email,dns-cname,http,https', ProductDcv::pick('email,dns-cname,http,https', 'email,dns-txt,dns-cname,http,dns,https'));
    }

    public function testSavedListIsTheFallback(): void
    {
        $this->assertSame('email,http', ProductDcv::pick(null, 'email,http'));
        $this->assertSame('email,http', ProductDcv::pick('', 'email,http'));
    }

    public function testListFromTheProductList(): void
    {
        $this->assertSame('email,dns-txt,http', ProductDcv::fromRaw(['dcv' => ['email', ' DNS-TXT ', 'http', '']]));
        $this->assertNull(ProductDcv::fromRaw(['dcv' => []]));
        $this->assertNull(ProductDcv::fromRaw(['id' => 'x']));
        $this->assertNull(ProductDcv::fromRaw(null));
    }
}
