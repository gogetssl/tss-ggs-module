<?php

namespace Tests\Unit\Update;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Update\Swap;

/** Swap::backward() on folders of a temporary directory (review finding 4: a failed move back must be told) */
class SwapTest extends TestCase
{
    private $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/swaptest-' . bin2hex(random_bytes(4));
        mkdir($this->root);
        foreach(['live', 'old', 'new'] as $dir)
        {
            mkdir($this->root . '/' . $dir);
        }
        TestSwap::$components = ['addons' => [$this->root . '/live/a', $this->root . '/old/a', $this->root . '/new/a']];
    }

    protected function tearDown(): void
    {
        @chmod($this->root . '/live', 0755);
        $rm = function($dir) use (&$rm) {
            foreach(is_dir($dir) ? array_diff(scandir($dir), ['.', '..']) : [] as $entry)
            {
                is_dir($dir . '/' . $entry) ? $rm($dir . '/' . $entry) : unlink($dir . '/' . $entry);
            }
            @rmdir($dir);
        };
        $rm($this->root);
    }

    public function testSwappedFolderGoesBack(): void
    {
        mkdir($this->root . '/live/a');
        file_put_contents($this->root . '/live/a/v', 'new');
        mkdir($this->root . '/old/a');
        file_put_contents($this->root . '/old/a/v', 'old');

        $this->assertTrue(TestSwap::backward());
        $this->assertSame('old', file_get_contents($this->root . '/live/a/v'));
        $this->assertSame('new', file_get_contents($this->root . '/new/a/v'));
        $this->assertDirectoryDoesNotExist($this->root . '/old/a');
    }

    public function testStoppedBetweenTheRenames(): void
    {
        mkdir($this->root . '/old/a');

        $this->assertTrue(TestSwap::backward());
        $this->assertDirectoryExists($this->root . '/live/a');
    }

    public function testFailedMoveBackIsReported(): void
    {
        if(function_exists('posix_geteuid') && posix_geteuid() === 0)
        {
            $this->markTestSkipped('root can rename into a read-only folder');
        }
        mkdir($this->root . '/old/a');
        chmod($this->root . '/live', 0555);

        $this->assertFalse(TestSwap::backward());
        // the only copy stays where it is
        $this->assertDirectoryExists($this->root . '/old/a');
    }
}

class TestSwap extends Swap
{
    public static $components = [];

    public static function components()
    {
        return self::$components;
    }
}
