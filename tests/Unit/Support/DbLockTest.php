<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Support\DbLock;

/** MySQL lock names are per server: every lock of the module carries its database (review 2.14.0, item 13) */
class DbLockTest extends TestCase
{
    public function testNameCarriesTheDatabase(): void
    {
        $this->assertSame(DbLock::name('tssggs_service_5', 'whmcs'), DbLock::name('tssggs_service_5', 'whmcs'));
        $this->assertNotSame(DbLock::name('tssggs_service_5', 'whmcs'), DbLock::name('tssggs_service_5', 'whmcs_staging'));
        $this->assertStringStartsWith('tssggs_service_5_', DbLock::name('tssggs_service_5', 'whmcs'));
        // MySQL refuses lock names over 64 characters
        $this->assertLessThanOrEqual(64, strlen(DbLock::name('tssggs_renewal_invoice_' . PHP_INT_MAX, 'whmcs')));
    }

    /** no lock name is written out where it is taken: each goes through DbLock (or the migration's own lockName) */
    public function testEveryLockGoesThroughDbLock(): void
    {
        $root  = dirname(__DIR__, 3) . '/modules/';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach($files as $file)
        {
            if($file->getExtension() !== 'php' || strpos($file->getPathname(), 'vendor') !== false)
            {
                continue;
            }
            $source = (string)file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression("/GET_LOCK\\('/", $source, $file->getPathname());
            if(preg_match_all("/\\\$lock\\s*=\\s*'tssggs_/", $source))
            {
                $this->fail('lock name without DbLock in ' . $file->getPathname());
            }
        }
        $this->assertStringContainsString("DbLock::name('tssggs_service_'", (string)file_get_contents($root . 'servers/TSSGGSModule/app/services/SSLStepThree.php'));
    }

    /** two renewals of a service at once bought two certificates: the renewal takes the order placement's lock, without waiting */
    public function testRenewalRunsUnderTheServiceLock(): void
    {
        $source = (string)file_get_contents(dirname(__DIR__, 3) . '/modules/servers/TSSGGSModule/app/services/Renew.php');
        $lock   = strpos($source, "DbLock::name('tssggs_service_' . (int)\$serviceId)");
        $taken  = strpos($source, 'GET_LOCK(?, 0)');
        $run    = strpos($source, '$this->renewLocked(');
        $this->assertNotFalse($lock);
        $this->assertNotFalse($taken);
        $this->assertNotFalse($run);
        $this->assertTrue($lock < $taken && $taken < $run, 'the lock is taken before anything is ordered');
        $this->assertSame(1, substr_count($source, '$this->renewLocked('), 'no way around the lock');
        $this->assertMatchesRegularExpression('/finally\s*\{\s*Capsule::select\(\'SELECT RELEASE_LOCK/', $source);
    }
}
