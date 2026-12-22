<?php

/**
 * Health check of the module updater (App\Libs\Update\Health). Called only by the updater itself, with a one-time
 * token whose hash it left in modules/.<folder>-update/health-<hash>.json (one file per check, so two checks never
 * replace each other's token; health.json of an earlier updater is read too); without a valid token it answers
 * nothing.
 * Loading WHMCS here loads every active addon's hooks.php - the new version of this module included - so code that
 * fails on this server fails here, before an update is kept.
 *
 *   mode "reset"    clears the web server's OPcache (checked before WHMCS is loaded, so stale code never runs here)
 *   mode "ping"     the running version answers
 *   mode "upgrade"  after the swap: runs WHMCS's addon upgrade from the previous version, then answers
 */

// from the command line (App\Libs\Update\Health::callCli) the token comes in the environment
$token = PHP_SAPI === 'cli' ? (string)getenv('TSSGGS_HEALTH_TOKEN') : (isset($_GET['token']) ? (string)$_GET['token'] : '');
$work   = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.' . strtolower(basename(__DIR__)) . '-update' . DIRECTORY_SEPARATOR;
$file   = '';
$stored = null;
if(preg_match('/^[0-9a-f]{64}$/', $token))
{
    // the running update may still be the previous version's updater, which writes health.json
    $file   = is_file($work . 'health-' . hash('sha256', $token) . '.json') ? $work . 'health-' . hash('sha256', $token) . '.json' : $work . 'health.json';
    $stored = json_decode((string)@file_get_contents($file), true);
}
if(!is_array($stored) || (int)($stored['expires'] ?? 0) < time() || !hash_equals((string)($stored['hash'] ?? ''), hash('sha256', $token)))
{
    http_response_code(404);
    exit;
}
@unlink($file); // one use only

header('Content-Type: application/json');
header('Cache-Control: no-store');

if(($stored['mode'] ?? '') === 'reset')
{
    $cleared = function_exists('opcache_reset') && @opcache_reset();
    echo json_encode(['ok' => true, 'reset' => $cleared]);
    exit;
}

$answer  = ['ok' => false];
$upgrade = ''; // ID of the upgrade this request began (App\Libs\Update\Health::begin)
try
{
    require_once dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'init.php';

    $server = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'servers' . DIRECTORY_SEPARATOR . basename(__DIR__);
    if(($stored['mode'] ?? '') === 'upgrade')
    {
        // every PHP file of the new version must at least parse (WHMCS hides errors of a module's hooks.php, so a
        // broken file would otherwise pass unnoticed and fail later on some page)
        foreach([__DIR__, $server] as $root)
        {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach($files as $item)
            {
                if(substr($item->getFilename(), -4) !== '.php' || strpos($item->getPathname(), DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR) !== false)
                {
                    continue;
                }
                try
                {
                    token_get_all((string)file_get_contents($item->getPathname()), TOKEN_PARSE);
                }
                catch(\ParseError $e)
                {
                    throw new \RuntimeException('syntax error in ' . substr($item->getPathname(), strlen(dirname(__DIR__, 3)) + 1) . ' line ' . $e->getLine() . ': ' . $e->getMessage());
                }
            }
        }
    }

    // the module's entry files run here, so an error in them is caught (WHMCS swallows errors of hooks.php)
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Kernel' . DIRECTORY_SEPARATOR . 'Boot.php';
    include __DIR__ . DIRECTORY_SEPARATOR . 'hooks.php';
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'TSSGGSModule.php';
    if(is_file($server . DIRECTORY_SEPARATOR . 'TSSGGSModule.php'))
    {
        require_once $server . DIRECTORY_SEPARATOR . 'TSSGGSModule.php';
    }
    $version = \TSSGGSModule\App\Kernel\Layout::version();

    if(($stored['mode'] ?? '') === 'upgrade')
    {
        // what WHMCS does when the version of the files changed: the addon's upgrade with the previous version, then
        // the new version stored - so it is not run again on the next admin page (running it twice is harmless too)
        require_once __DIR__ . DIRECTORY_SEPARATOR . 'TSSGGSModule.php';
        $from = (string)($stored['from'] ?? '');
        // the updater follows the upgrade in the database: it goes on when nobody waits for the answer any more
        @ignore_user_abort(true);
        @set_time_limit(0);
        if(!empty($stored['id'])) // an earlier updater sends none
        {
            \TSSGGSModule\App\Libs\Update\Health::begin((string)$stored['id']);
            $upgrade = (string)$stored['id'];
        }
        if($from !== '' && function_exists('TSSGGSModule_upgrade'))
        {
            // a failed database change fails the check: the update is undone instead of kept with half a schema
            $upgraded = TSSGGSModule_upgrade(['version' => $from]);
            if(is_array($upgraded) && ($upgraded['status'] ?? '') !== 'success')
            {
                throw new \RuntimeException('the database upgrade failed: ' . (string)($upgraded['description'] ?? 'no reason given'));
            }
        }
        \WHMCS\Database\Capsule::table('tbladdonmodules')->where('module', 'TSSGGSModule')->where('setting', 'version')->update(['value' => $version]);
    }

    $answer = ['ok' => true, 'version' => $version, 'php' => PHP_VERSION,
               'opcache_ok' => \TSSGGSModule\App\Libs\Update\Preflight::opcacheOk()];
}
catch(\Throwable $e)
{
    $answer = ['ok' => false, 'error' => get_class($e) . ': ' . $e->getMessage()];
}
if($upgrade !== '')
{
    $answer['started'] = true;
    \TSSGGSModule\App\Libs\Update\Health::finish($upgrade, $answer);
}

echo json_encode($answer);
