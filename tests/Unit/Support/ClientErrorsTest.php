<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\Server\ClientArea;

/** The client sees the module's own messages, never a database or PHP error (review 2.14.0, item 31) */
class ClientErrorsTest extends TestCase
{
    private static function forClient(\Throwable $e): bool
    {
        $method = new \ReflectionMethod(ClientArea::class, 'forClient');
        $method->setAccessible(true);

        return $method->invoke(null, $e);
    }

    public function testModuleMessagesReachTheClient(): void
    {
        $this->assertTrue(self::forClient(new \Exception('The SSL configuration has already been submitted for this service.')));
        $this->assertTrue(self::forClient(new \RuntimeException('Unknown action')));
    }

    public function testInternalErrorsDoNot(): void
    {
        $this->assertFalse(self::forClient(new \PDOException("SQLSTATE[42S22]: Column not found: 1054 Unknown column 'x'")));
        $this->assertFalse(self::forClient(new \TypeError('Argument #1 must be of type array, null given')));
        $this->assertFalse(self::forClient(new \Exception('')));
    }
}
