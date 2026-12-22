<?php

namespace Tests\Unit\Migration;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Migration\SalesSince;
use TSSGGSModule\App\Migration\Store;

/** A completed migration with new orders or renewals is not rolled back: the legacy module would not know them */
class SalesSinceTest extends TestCase
{
    public function testNothingSold(): void
    {
        $this->assertSame(['orders' => 0, 'renewals' => 0], SalesSince::summarise([], []));
    }

    public function testOrdersAndRenewalsAreCountedPerService(): void
    {
        // service 5: sold after the migration and its order; 7: configured only now; 8: one renewal in several rows
        $this->assertSame(['orders' => 2, 'renewals' => 1], SalesSince::summarise(['5'], [
            [5, 'addOrder'], [7, 'smime'], [8, 'renewOrder'], [8, 'renewalDone'], [8, 'renewalPending'],
        ]));
        // renewed on a new order: one sale, the new service
        $this->assertSame(['orders' => 1, 'renewals' => 0], SalesSince::summarise([9], [[9, 'renewalPending']]));
    }

    public function testARunThatIsNotCompletedMayAlwaysBeRolledBack(): void
    {
        foreach([Store::RUN_FAILED, Store::RUN_SWITCHING, Store::RUN_RUNNING] as $status)
        {
            // no query is made (there is no database here)
            $this->assertSame(['orders' => 0, 'renewals' => 0], SalesSince::count(['status' => $status]));
        }
    }
}
