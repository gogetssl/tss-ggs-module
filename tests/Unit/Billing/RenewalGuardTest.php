<?php

namespace Tests\Unit\Billing;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Billing\RenewalGuard;

/** One payment renews a service once: a repeated Renew must not buy a second certificate */
class RenewalGuardTest extends TestCase
{
    const NOW = 1800000000;

    private function covers(array $done, int $payment = 7, string $status = 'pending'): bool
    {
        return RenewalGuard::covers($done + ['at' => self::NOW - 3600, 'invoice' => 7, 'target' => 1], $payment, $status, self::NOW);
    }

    public function testTheSamePaymentIsRefused(): void
    {
        $this->assertTrue($this->covers([]));
        $this->assertTrue($this->covers([], 7, 'active'));
        // a service without invoices (renewed by hand)
        $this->assertTrue($this->covers(['invoice' => 0], 0));
        // the order's status is not known
        $this->assertTrue($this->covers([], 7, ''));
    }

    public function testANewPaymentRenews(): void
    {
        $this->assertFalse($this->covers([], 8));
        // an older invoice paid later is a new payment too
        $this->assertFalse($this->covers([], 6));
        $this->assertFalse($this->covers(['invoice' => 0], 8));
    }

    public function testAnEndedOrderMayBePlacedAgain(): void
    {
        foreach(['cancelled', 'Canceled', 'rejected', 'failed', 'revoked', 'refunded'] as $status)
        {
            $this->assertFalse($this->covers([], 7, $status), $status);
        }
    }

    public function testNextYearsRenewalWithoutAnInvoice(): void
    {
        $this->assertTrue($this->covers(['at' => self::NOW - 299 * 86400, 'invoice' => 0], 0));
        $this->assertFalse($this->covers(['at' => self::NOW - 335 * 86400, 'invoice' => 0], 0));
    }

    /** a monthly CodeGuard licence without invoices may be renewed by hand every month */
    public function testTheTermSetsHowLongARenewalCounts(): void
    {
        $this->assertTrue($this->covers(['at' => self::NOW - 20 * 86400, 'invoice' => 0, 'months' => 1], 0));
        $this->assertFalse($this->covers(['at' => self::NOW - 28 * 86400, 'invoice' => 0, 'months' => 1], 0));
        $this->assertTrue($this->covers(['at' => self::NOW - 28 * 86400, 'invoice' => 0, 'months' => 12], 0));
    }

    public function testNothingRemembered(): void
    {
        $this->assertFalse(RenewalGuard::covers([], 0, '', self::NOW));
    }

    /** checked under the service lock, before anything is ordered; remembered on every way a renewal is placed */
    public function testRenewAsksTheGuard(): void
    {
        $source = (string)file_get_contents(dirname(__DIR__, 3) . '/modules/servers/TSSGGSModule/app/services/Renew.php');
        $this->assertMatchesRegularExpression('/GET_LOCK.*RenewalGuard::check\(.*\$this->renewLocked\(/s', $source);
        $this->assertSame(4, substr_count($source, 'RenewalGuard::remember('));
    }
}
