<?php

namespace Tests\Unit\Certificates;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Certificates\RecheckLimit;

/** The certificate authority is asked to check a validation at most once an hour per order */
class RecheckLimitTest extends TestCase
{
    public function testNoRequestYetMayAskNow(): void
    {
        $this->assertSame(0, RecheckLimit::minutesLeft(0, 1000000));
    }

    public function testRefusedWithinTheHour(): void
    {
        $now = 1000000;
        $this->assertSame(60, RecheckLimit::minutesLeft($now, $now));
        $this->assertSame(50, RecheckLimit::minutesLeft($now - 600, $now));
        $this->assertSame(1, RecheckLimit::minutesLeft($now - 3599, $now));
    }

    public function testAllowedAfterAnHour(): void
    {
        $now = 1000000;
        $this->assertSame(0, RecheckLimit::minutesLeft($now - 3600, $now));
        $this->assertSame(0, RecheckLimit::minutesLeft($now - 86400, $now));
    }

    public function testAClockSetBackDoesNotLockTheButton(): void
    {
        $this->assertSame(0, RecheckLimit::minutesLeft(1000600, 1000000));
    }

    public function testMinutesAgoIsNeverZero(): void
    {
        $this->assertSame(1, RecheckLimit::minutesAgo(1000000, 1000005));
        $this->assertSame(10, RecheckLimit::minutesAgo(1000000, 1000600));
    }
}
