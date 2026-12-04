<?php

namespace Tests\Unit\Products;

use TSSGGSModule\App\Libs\Products\ProductReplacement;
use PHPUnit\Framework\TestCase;

/** M-06: what the admin is warned about when a discontinued product is renewed as another one */
class ProductReplacementTest extends TestCase
{
    private function product(array $over = []): array
    {
        return array_replace_recursive([
            'validation'  => 'DV',
            'common_name' => ['wildcard_allowed' => false],
            'san'         => ['max' => 247, 'single_allowed' => true, 'wildcard_allowed' => false],
            'prices'      => [['term' => 12, 'base' => ['single' => ['selling' => 10.5]]], ['term' => 24, 'base' => ['single' => ['selling' => 19]]]],
        ], $over);
    }

    public function testSameCapabilitiesNoWarning(): void
    {
        $this->assertSame([], ProductReplacement::mismatches($this->product(), $this->product(['san' => ['max' => 250]])));
    }

    public function testEveryDifferenceIsReported(): void
    {
        $old = $this->product(['common_name' => ['wildcard_allowed' => true], 'san' => ['wildcard_allowed' => true]]);
        $new = $this->product(['validation' => 'OV', 'san' => ['max' => 2], 'prices' => [['term' => 12, 'base' => ['single' => ['selling' => 30]]]]]);
        $new['prices'] = [['term' => 12, 'base' => ['single' => ['selling' => 30]]]];

        $this->assertSame([
            'validation'   => ['from' => 'DV', 'to' => 'OV'],
            'wildcard'     => [],
            'san_max'      => ['from' => 247, 'to' => 2],
            'san_wildcard' => [],
            'terms'        => ['months' => '24'],
        ], ProductReplacement::mismatches($old, $new));
    }

    public function testNoSanSupportIsOneWarning(): void
    {
        $new = $this->product();
        unset($new['san']);

        $this->assertSame(['san' => []], ProductReplacement::mismatches($this->product(), $new));
    }

    public function testTermsAndCost(): void
    {
        $this->assertSame([12, 24], ProductReplacement::terms($this->product()));
        $this->assertSame(10.5, ProductReplacement::cost($this->product(), 12));
        $this->assertNull(ProductReplacement::cost($this->product(), 36));
    }

    public function testOnlyASoldProductOfTheSameCategory(): void
    {
        $this->assertTrue(ProductReplacement::usable([], 'tls', 'TLS'));
        $this->assertFalse(ProductReplacement::usable(['missing_since' => '2026-12-01'], 'tls', 'tls'));
        $this->assertFalse(ProductReplacement::usable([], 'caas', 'tls'));
    }
}
