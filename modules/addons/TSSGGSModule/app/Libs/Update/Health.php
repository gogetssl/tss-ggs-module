<?php

namespace TSSGGSModule\App\Libs\Update;

use TSSGGSModule\App\Libs\Support\DbLock;
use TSSGGSModule\App\Libs\Support\Edition;
use WHMCS\Database\Capsule;

/**
 * Asks the module, in a separate request through the web server, whether it loads: modules/addons/<folder>/update-health.php.
 * That request runs WHMCS's init.php, which loads every active addon's hooks.php, so new code that fails on this
 * server fails there - before the update is kept - and not on the admin's next page.
 *
 * The request carries a one-time token (stored as a hash, valid 5 minutes, one file per check): without it the
 * endpoint answers nothing.
 *
 * The database upgrade of a large install can take longer than a web request may. No answer then says nothing about
 * it, so the check does not go by the HTTP answer alone: the request that runs the upgrade holds a MySQL lock and
 * writes what became of it to the database (RESULT: waiting > running > done). While the lock is held the updater
 * waits; a lock that is free without a result means the request died. A request that has not started its upgrade when
 * the updater gives up on it is cancelled, so the upgrade never runs twice.
 */
class Health
{
    const SETTING = 'moduleUpdateHealth';

    /** setting: the upgrade being checked [id, state, answer] */
    const RESULT = 'moduleUpdateResult';

    /** seconds the web check may take to answer; an upgrade that runs longer is followed in the database */
    const WEB_TIMEOUT = 120;

    /** longest wait for a running database upgrade, in seconds */
    const MAX_WAIT = 1800;

    /** The last answer of ping() (what the web server's PHP reported) */
    public static $lastAnswer = [];

    /** Clears the web server's OPcache from inside it (a command-line run can not) */
    public static function resetWebOpcache()
    {
        try
        {
            self::call('reset');
        }
        catch(\Throwable $e)
        {
        }
    }

    /** The running version answers: true, or why not */
    public static function ping()
    {
        try
        {
            $answer           = self::call('ping');
            self::$lastAnswer = $answer;

            return !empty($answer['ok']) ? true : (string)($answer['error'] ?? 'no answer');
        }
        catch(\Throwable $e)
        {
            return $e->getMessage();
        }
    }

    /**
     * After the swap: the new files run WHMCS's addon upgrade (new tables / columns) and report their version
     * @return array ['ok' => bool, 'version' => ..., 'error' => ..., 'started' => the database upgrade began,
     *                'running' => it is still running after MAX_WAIT]
     */
    public static function upgradeAndCheck($expectedVersion, $fromVersion)
    {
        try
        {
            self::resetWebOpcache();
            $answer = self::call('upgrade', ['from' => $fromVersion, 'id' => self::expect()]);
        }
        catch(\Throwable $e)
        {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
        if(empty($answer['ok']))
        {
            return ['ok' => false, 'error' => (string)($answer['error'] ?? 'the new version did not answer'),
                    'started' => !empty($answer['started']), 'running' => !empty($answer['running'])];
        }
        if((string)($answer['version'] ?? '') !== (string)$expectedVersion)
        {
            return ['ok' => false, 'error' => 'the new files report version ' . ($answer['version'] ?? '?'), 'started' => !empty($answer['started'])];
        }

        return $answer;
    }

    // ------------------------------------------------------------------ the upgrade in the database

    /** The updater: an upgrade request is about to be sent. Returns its ID */
    protected static function expect(): string
    {
        $id = bin2hex(random_bytes(8));
        State::set(['id' => $id, 'state' => 'waiting'], self::RESULT);

        return $id;
    }

    /** both editions of the module can run on one database: each has its own lock */
    protected static function resultLock(): string
    {
        return DbLock::name('tssggs_upgrade_' . strtolower(Edition::folder()));
    }

    protected static function lockResult(int $wait): bool
    {
        return (int)(Capsule::selectOne('SELECT GET_LOCK(?, ?) AS l', [self::resultLock(), $wait])->l ?? 0) === 1;
    }

    protected static function unlockResult(): void
    {
        Capsule::select('SELECT RELEASE_LOCK(?)', [self::resultLock()]);
    }

    /**
     * The request that runs the upgrade (update-health.php): called right before it. Throws when the updater does not
     * wait for it any more. The lock is held until finish(), or until the process ends.
     */
    public static function begin(string $id): void
    {
        if(!self::lockResult(10))
        {
            throw new \RuntimeException('another database upgrade of the module is running');
        }
        $record = State::get(self::RESULT);
        if(($record['id'] ?? '') !== $id || ($record['state'] ?? '') !== 'waiting')
        {
            self::unlockResult();
            throw new \RuntimeException('the update does not wait for this check any more');
        }
        State::set(['id' => $id, 'state' => 'running'], self::RESULT);
    }

    /** ... and what became of it */
    public static function finish(string $id, array $answer): void
    {
        State::set(['id' => $id, 'state' => 'done', 'answer' => $answer], self::RESULT);
        self::unlockResult();
    }

    /**
     * What the record of an upgrade says: 'done', 'wait' (it runs), 'died' (it began and its process is gone) or
     * 'not started'
     */
    public static function outcome(array $record, string $id, bool $lockFree): string
    {
        $state = ($record['id'] ?? '') === $id ? (string)($record['state'] ?? '') : '';
        if($state === 'done')
        {
            return 'done';
        }
        if(!$lockFree)
        {
            return 'wait';
        }

        return $state === 'running' ? 'died' : 'not started';
    }

    /**
     * The upgrade request ended without an answer ($error): waits for its upgrade when it runs and returns the answer.
     * Null when the upgrade never started - it can not start any more then.
     */
    protected static function settle(string $id, string $error): ?array
    {
        try
        {
            return self::waitFor($id, $error);
        }
        catch(\Throwable $e)
        {
            // not known: the upgrade counts as running, so nothing is started again or put back under it
            return ['ok' => false, 'started' => true, 'running' => true, 'error' => 'the state of the database upgrade could not be read (' . $e->getMessage() . ')'];
        }
    }

    protected static function waitFor(string $id, string $error): ?array
    {
        $until = time() + self::MAX_WAIT;
        while(true)
        {
            $free = self::lockResult(0);
            try
            {
                $record  = State::get(self::RESULT);
                $outcome = self::outcome($record, $id, $free);
                if($outcome === 'not started')
                {
                    State::set(['id' => $id, 'state' => 'cancelled'], self::RESULT);

                    return null;
                }
            }
            finally
            {
                if($free)
                {
                    self::unlockResult();
                }
            }
            if($outcome === 'done')
            {
                return (array)($record['answer'] ?? []);
            }
            if($outcome === 'died')
            {
                return ['ok' => false, 'started' => true, 'error' => 'the database upgrade stopped before it finished (' . $error . ')'];
            }
            if(time() >= $until)
            {
                return ['ok' => false, 'started' => true, 'running' => true,
                        'error' => 'the database upgrade is still running after ' . (int)round(self::MAX_WAIT / 60) . ' minutes'];
            }
            Swap::keepAlive();
            sleep(2);
        }
    }

    /** How the last check reached the module: 'web' (through the web server) or 'cli' (a separate command-line PHP) */
    public static $via = '';

    /**
     * Through the web server first. When that is blocked (password-protected site, firewall) and the update runs from
     * the command line, a separate command-line PHP process runs the same check instead. A PHP error (HTTP 5xx) in
     * the web check is a failure and is never retried another way. An upgrade that began is never sent again either:
     * its result is waited for.
     */
    protected static function call($mode, array $params = [])
    {
        try
        {
            self::$via = 'web';

            return self::callWeb($mode, $params);
        }
        catch(\RuntimeException $e)
        {
            $answer = $mode === 'upgrade' ? self::settle($params['id'], $e->getMessage()) : null;
            if($answer !== null)
            {
                return $answer;
            }
            if(PHP_SAPI !== 'cli' || $mode === 'reset' || $e->getCode() >= 500)
            {
                throw $e;
            }
        }

        self::$via = 'cli';
        if($mode !== 'upgrade')
        {
            return self::callCli($mode, $params);
        }
        // its own ID: the web request given up above must not start with it
        $params['id'] = self::expect();
        try
        {
            return self::callCli($mode, $params);
        }
        catch(\RuntimeException $e)
        {
            $answer = self::settle($params['id'], $e->getMessage());
            if($answer === null)
            {
                throw $e;
            }

            return $answer;
        }
    }

    /**
     * A new one-time token; its file is named after its hash, so a check started meanwhile (an administrator opening
     * the update page during an install) does not replace it
     */
    protected static function token($mode, array $params)
    {
        $token = bin2hex(random_bytes(32));
        Workdir::ensure();
        // tokens of checks that ended without removing their file
        foreach(glob(Workdir::path('health-*.json')) ?: [] as $old)
        {
            if(@filemtime($old) < time() - 600)
            {
                @unlink($old);
            }
        }
        $file = self::tokenFile($token);
        file_put_contents($file, json_encode(['hash' => hash('sha256', $token), 'mode' => $mode, 'expires' => time() + 300] + $params));
        Workdir::share($file);

        return $token;
    }

    /**
     * The file of a token, read by the update-health.php that is installed now. After a rollback that can be the one
     * of a version before 2.15.0, which knows health.json only
     */
    protected static function tokenFile($token)
    {
        $installed = (string)@file_get_contents(Workdir::addonDir() . DIRECTORY_SEPARATOR . 'update-health.php');

        return Workdir::path(self::tokenFileName($token, $installed));
    }

    /** @param string $healthSource the installed update-health.php */
    public static function tokenFileName($token, $healthSource): string
    {
        return strpos($healthSource, "'health-'") !== false ? 'health-' . hash('sha256', $token) . '.json' : 'health.json';
    }

    protected static function callCli($mode, array $params)
    {
        if(!function_exists('proc_open') || in_array('proc_open', array_map('trim', explode(',', (string)ini_get('disable_functions'))), true))
        {
            throw new \RuntimeException('the web check is blocked and proc_open is disabled');
        }
        $token = self::token($mode, $params);
        try
        {
            $script  = Workdir::addonDir() . DIRECTORY_SEPARATOR . 'update-health.php';
            $process = proc_open([PHP_BINARY, $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname($script), ['TSSGGS_HEALTH_TOKEN' => $token] + getenv());
            if(!is_resource($process))
            {
                throw new \RuntimeException('cannot start PHP');
            }
            $body = stream_get_contents($pipes[1]);
            $err  = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($process);
        }
        finally
        {
            @unlink(self::tokenFile($token));
        }
        // the answer is the last JSON line; anything before it is output of PHP itself (warnings, errors)
        $answer = null;
        foreach(array_reverse(preg_split('/\R/', trim((string)$body))) as $line)
        {
            if(substr(ltrim($line), 0, 1) === '{')
            {
                $answer = json_decode($line, true);
                break;
            }
        }
        if(!is_array($answer))
        {
            $output = trim(strip_tags($err . ' ' . $body));
            throw new \RuntimeException('command-line check: exit ' . $code . ($output !== '' ? ', ' . mb_substr(preg_replace('/\s+/', ' ', $output), 0, 300) : ''));
        }

        return $answer;
    }

    /** The address the web check opens (without its one-time token) */
    public static function url()
    {
        return rtrim((string)\WHMCS\Config\Setting::getValue('SystemURL'), '/') . '/modules/addons/' . rawurlencode(Edition::folder()) . '/update-health.php';
    }

    protected static function callWeb($mode, array $params)
    {
        $token = self::token($mode, $params);
        try
        {
            $url = self::url() . '?token=' . $token;

            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => self::WEB_TIMEOUT,
                CURLOPT_USERAGENT      => 'TSSGGSModule-Updater/' . State::installedVersion(),
            ]);
            $body   = curl_exec($curl);
            $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $error  = curl_error($curl);
            curl_close($curl);
        }
        finally
        {
            @unlink(self::tokenFile($token));
        }

        if($body === false)
        {
            throw new \RuntimeException($error ?: 'no connection');
        }
        $answer = json_decode((string)$body, true);
        if(!is_array($answer))
        {
            throw new \RuntimeException('HTTP ' . $status . ($status >= 500 ? ' (PHP error in the module)' : ''), $status);
        }

        return $answer;
    }
}
