<?php

namespace Tests\Unit\Products;

use TSSGGSModule\App\Libs\Products\SyncIgnore;
use PHPUnit\Framework\TestCase;

/** "Ignore in sync": the stored list of WHMCS product IDs the catalogue sync leaves alone */
class SyncIgnoreTest extends TestCase
{
    public function testNothingStored(): void
    {
        $this->assertSame([], SyncIgnore::parse(null));
        $this->assertSame([], SyncIgnore::parse(''));
        $this->assertSame([], SyncIgnore::parse('[]'));
        $this->assertSame([], SyncIgnore::parse('not json'));
    }

    public function testIdsCleanedSortedOnce(): void
    {
        $this->assertSame([3, 12, 80], SyncIgnore::parse('[80, "12", 3, 80, 0, -4, "x", null, [5], {"a": 7}]'));
    }

    public function testASingleNumber(): void
    {
        $this->assertSame([42], SyncIgnore::parse('42'));
    }
}
