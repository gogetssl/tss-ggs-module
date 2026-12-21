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
