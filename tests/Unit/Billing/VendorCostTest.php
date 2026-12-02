<?php

namespace Tests\Unit\Billing;

use TSSGGSModule\App\Libs\Billing\VendorCost;
use PHPUnit\Framework\TestCase;

/** The reseller cost of a gateway price: selling + VAT (DV-07) */
class VendorCostTest extends TestCase
{
    public function testCostIsSellingPlusTax(): void
    {
        $this->assertSame(8.81, VendorCost::of(['selling' => 7.28, 'tax' => 1.53]));
        $this->assertSame(7.4, VendorCost::of(['selling' => 7.4, 'tax' => 0]));
    }

    public function testAnswerWithoutTaxCountsAsNoTax(): void
    {
        $this->assertSame(12.5, VendorCost::of(['selling' => '12.50']));
        $this->assertSame(0.0, VendorCost::tax(['selling' => 12.5]));
    }

    public function testNoSellingPriceIsNoCost(): void
    {
        $this->assertNull(VendorCost::of(null));
        $this->assertNull(VendorCost::of(['tax' => 1]));
        $this->assertNull(VendorCost::of(['selling' => null]));
    }

    public function testBaseOfATermPrefersSingleThenWildcardThenFlat(): void
    {
        $term = ['term' => 12, 'base' => ['single' => ['selling' => 10, 'tax' => 2.1], 'wildcard' => ['selling' => 50, 'tax' => 10.5]]];
        $this->assertSame(12.1, VendorCost::base($term));
        $this->assertSame(60.5, VendorCost::base(['base' => ['wildcard' => ['selling' => 50, 'tax' => 10.5]]]));
        $this->assertSame(23.2, VendorCost::base(['term' => 1, 'selling' => 23.2, 'tax' => 0]));
        $this->assertNull(VendorCost::base(['term' => 12]));
    }

    public function testAdditionalDomainCost(): void
    {
        $term = ['san' => ['single' => ['selling' => 5, 'tax' => 1.05], 'wildcard' => ['selling' => 40, 'tax' => 8.4]]];
        $this->assertSame(6.05, VendorCost::san($term, 'single'));
        $this->assertSame(48.4, VendorCost::san($term, 'wildcard'));
        $this->assertNull(VendorCost::san(['san' => []], 'single'));
    }
}
