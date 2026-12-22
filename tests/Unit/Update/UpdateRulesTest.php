<?php

namespace Tests\Unit\Update;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Update\Health;
use TSSGGSModule\App\Libs\Update\Installer;

/** Rules of the module updater and its public files (review 2.14.0, items 5, 6 and 8) */
class UpdateRulesTest extends TestCase
{
    protected static function source(string $path): string
    {
        return (string)file_get_contents(dirname(__DIR__, 3) . '/modules/' . $path);
    }

    /** every step holds update.lock: a second admin can not change new/ under a running install */
    public function testEveryStepHoldsTheUpdateLock(): void
    {
        $installer = self::source('addons/TSSGGSModule/app/Libs/Update/Installer.php');
        foreach(['prepare()', 'backup()', 'install($adminId = 0)', 'rollback($adminId = 0)'] as $step)
        {
            $this->assertMatchesRegularExpression('/public static function ' . preg_quote($step, '/') . '\s*\{\s*return self::locked\(/', $installer, $step);
        }
        // taken once per step: a second flock of the same process would lock itself out
        $this->assertSame(1, substr_count($installer, 'Swap::lock()'));
    }

    /** the health check reads its own token file (and the one of an earlier updater), and fails a failed upgrade */
    public function testHealthCheck(): void
    {
        $health = self::source('addons/TSSGGSModule/update-health.php');
        $this->assertStringContainsString("'health-' . hash('sha256', \$token) . '.json'", $health);
        $this->assertStringContainsString("\$work . 'health.json'", $health);
        $this->assertStringContainsString("(\$upgraded['status'] ?? '') !== 'success'", $health);
    }

    /** after a rollback the check is answered by the older version's file: before 2.15.0 it reads health.json only */
    public function testTokenFileFitsTheInstalledVersion(): void
    {
        $this->assertSame('health-' . hash('sha256', 'abc') . '.json', Health::tokenFileName('abc', self::source('addons/TSSGGSModule/update-health.php')));
        $before = "\$file  = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.' . strtolower(basename(__DIR__)) . '-update' . DIRECTORY_SEPARATOR . 'health.json';";
        $this->assertSame('health.json', Health::tokenFileName('abc', $before));
        $this->assertSame('health.json', Health::tokenFileName('abc', ''));
    }

    /** no answer in time says nothing about the database upgrade: its lock and its record do (item 7) */
    public function testOutcomeOfAnUpgradeWithoutAnswer(): void
    {
        $this->assertSame('wait', Health::outcome(['id' => 'a', 'state' => 'running'], 'a', false));
        $this->assertSame('died', Health::outcome(['id' => 'a', 'state' => 'running'], 'a', true));
        $this->assertSame('done', Health::outcome(['id' => 'a', 'state' => 'done'], 'a', false));
        $this->assertSame('done', Health::outcome(['id' => 'a', 'state' => 'done'], 'a', true));
        $this->assertSame('not started', Health::outcome(['id' => 'a', 'state' => 'waiting'], 'a', true));
        // the record of another update says nothing about this one
        $this->assertSame('not started', Health::outcome(['id' => 'b', 'state' => 'running'], 'a', true));
        $this->assertSame('not started', Health::outcome([], 'a', true));
    }

    /** the previous files never come back under a running upgrade, or on a database they can not work with (item 7) */
    public function testWhenAFailedUpdateIsUndone(): void
    {
        $this->assertTrue(Installer::canUndo(['ok' => false], true));
        $this->assertTrue(Installer::canUndo(['ok' => false], false));
        $this->assertTrue(Installer::canUndo(['ok' => false, 'started' => true], true));
        $this->assertFalse(Installer::canUndo(['ok' => false, 'started' => true], false));
        $this->assertFalse(Installer::canUndo(['ok' => false, 'started' => true, 'running' => true], true));
        $this->assertFalse(Installer::canUndo(['ok' => false, 'started' => true, 'running' => true], false));
    }

    /** the request says it began before the first database change, and what became of it (item 7) */
    public function testUpgradeRequestReportsToTheDatabase(): void
    {
        $health = self::source('addons/TSSGGSModule/update-health.php');
        $this->assertMatchesRegularExpression('/ignore_user_abort\(true\).*Health::begin\(.*TSSGGSModule_upgrade\(\[.*Health::finish\(/s', $health);
    }

    /** a journal that can not be written stops the swap before its first rename (review item 28) */
    public function testJournalWriteIsChecked(): void
    {
        $swap = self::source('addons/TSSGGSModule/app/Libs/Update/Swap.php');
        $this->assertStringContainsString("@file_put_contents(\$file . '.tmp', \$json) !== strlen(\$json)", $swap);
        $this->assertMatchesRegularExpression("/self::writeJournal\\(\\['state' => 'swapping'[^\\n]*'pid'[^\\n]*\\n\\s*try/", $swap);
    }

    /** the schema steps run one request at a time and a failing step is reported (review item 26) */
    public function testSchemaStepsAreLockedAndReported(): void
    {
        $schema = self::source('addons/TSSGGSModule/app/Database/Schema.php');
        $this->assertStringContainsString("DbLock::name('tssggs_schema')", $schema);
        $this->assertStringContainsString('self::reportFailure($number, $what, $e);', $schema);
    }

    /** held legacy commands are marked before they run and replayed by the cron when a run ended without it (item 22) */
    public function testHeldCommandsRunOnce(): void
    {
        $block = self::source('addons/TSSGGSModule/app/Migration/LegacyBlock.php');
        $this->assertStringContainsString("->update(['status' => self::HELD_RUNNING", $block);
        $this->assertStringContainsString('interrupted while it ran', $block);
        $this->assertStringContainsString('LegacyBlock::replay((int)$runId)', self::source('addons/TSSGGSModule/app/Migration/Engine.php'));
    }

    /** the cron ends an unpaid subscription only under the lock its payment takes, after a second check (item 23) */
    public function testUnpaidSubscriptionEndsUnderThePaymentLock(): void
    {
        $renewals = self::source('addons/TSSGGSModule/app/Libs/Subscriptions/SubscriptionRenewals.php');
        $this->assertMatchesRegularExpression('/SubscriptionBilling::lockName\(\$serviceId\).*?if\(self::overdueRenewalInvoice\(\$serviceId\)\)\s*\{\s*self::close/s', $renewals);
        $billing = self::source('addons/TSSGGSModule/app/Libs/Subscriptions/SubscriptionBilling.php');
        $this->assertStringContainsString('$lock   = self::lockName($serviceId);', $billing);
    }

    /** a module job always holds cron.lock, also before the first update made the work folder (item 27) */
    public function testCronAlwaysHoldsItsLock(): void
    {
        $cron = self::source('addons/TSSGGSModule/cron/cron.php');
        $this->assertStringContainsString('Workdir::ensure();', $cron);
        $this->assertStringNotContainsString("if (!\$moduleUpdateCommand && is_dir(", $cron);
    }

    /** an issued certificate without its files is not stored as issued (no e-mail without the certificate, item 29) */
    public function testIssuedWithoutFilesIsReadAgain(): void
    {
        $sync = self::source('addons/TSSGGSModule/app/Libs/Certificates/CertificateSyncHelpers.php');
        $this->assertMatchesRegularExpression('/if\(\$orderData\[\'order\'\]\[\'status\'\] == \'active\' && !\$orderFiles\)\s*\{\s*throw new Exception/', $sync);
    }

    /** the server module's entry file stops a direct request before any module code (item 37) */
    public function testServerEntryGuardComesFirst(): void
    {
        $entry = self::source('servers/TSSGGSModule/TSSGGSModule.php');
        $this->assertLessThan(strpos($entry, "require_once __DIR__ . DIRECTORY_SEPARATOR . 'Boot.php'"), strpos($entry, 'if (!defined("WHMCS"))'));
    }

    /** Direct web requests for the module's PHP files are refused, except the ones that are public by design */
    public function testHtaccessLeavesOnlyThePublicFilesOpen(): void
    {
        $this->assertSame(1, preg_match('/<FilesMatch "([^"]+)">/', self::source('addons/TSSGGSModule/.htaccess'), $m));
        $denied = '/' . $m[1] . '/';
        foreach(['webhook.php', 'update-health.php', 'css.php', 'js.php', 'components.php', 'logo.png'] as $open)
        {
            $this->assertDoesNotMatchRegularExpression($denied, $open, $open);
        }
        foreach(['TSSGGSModule.php', 'hooks.php', 'cron.php', 'Boot.php', 'old-webhook.php'] as $closed)
        {
            $this->assertMatchesRegularExpression($denied, $closed, $closed);
        }
    }
}
