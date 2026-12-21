<?php

namespace Tests\Unit\Update;

use PHPUnit\Framework\TestCase;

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
