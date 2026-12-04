<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Support\TraceId;

/** M-02: X-Trace-Id is a UUID version 7, one per action, a new one per cron job */
class TraceIdTest extends TestCase
{
    public function testUuidVersion7(): void
    {
        for($i = 0; $i < 50; $i++)
        {
            $this->assertTrue(TraceId::isValid(TraceId::generate()));
        }
        $this->assertFalse(TraceId::isValid('6ba7b810-9dad-11d1-80b4-00c04fd430c8')); // version 1
        $this->assertFalse(TraceId::isValid('not-a-uuid'));
    }

    public function testTimestampInTheFirst48Bits(): void
    {
        $ms = 1764855936123; // 2025-12-04T13:45:36.123Z
        $id = TraceId::generate($ms);

        $this->assertSame(sprintf('%012x', $ms), str_replace('-', '', substr($id, 0, 13)));
        $this->assertLessThan(TraceId::generate($ms + 1), $id);
    }

    public function testOutsideACronJobAnIterationKeepsTheId(): void
    {
        $this->setCron(false);
        $id = TraceId::current();
        TraceId::nextItem();
        $this->assertSame($id, TraceId::current());
    }

    public function testInACronJobEachIterationGetsItsOwnId(): void
    {
        $job = TraceId::startJob();
        TraceId::nextItem();
        $first = TraceId::current();
        $this->assertNotSame($job, $first);
        $this->assertSame($first, TraceId::current()); // all requests of one order share it
        TraceId::nextItem();
        $this->assertNotSame($first, TraceId::current());
        $this->setCron(false);
    }

    public function testOneIdPerActionANewOneWhenAJobBegins(): void
    {
        $first = TraceId::current();
        $this->assertSame($first, TraceId::current());

        $job = TraceId::begin();
        $this->assertNotSame($first, $job);
        $this->assertSame($job, TraceId::current());
    }

    private function setCron(bool $on): void
    {
        $property = new \ReflectionProperty(TraceId::class, 'cron');
        $property->setAccessible(true);
        $property->setValue(null, $on);
    }
}
