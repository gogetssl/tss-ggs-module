<?php

namespace TSSGGSModule\App\Libs\Support;

/**
 * Trace ID of the gateway requests (M-02, rules of the gateway team 2026-12-04): sent in the X-Trace-Id header as a
 * UUID version 7, one ID per action - not per request. Everything one action asks the gateway (a page load, a click,
 * one AJAX call, one iteration of a cron job) carries the same ID, so the gateway team can find all requests of that
 * action by one value. The ID is also written with each request in the module log (Logs page).
 *
 * An action is one PHP request (page load, click, AJAX call). In a cron job every iteration is an action of its own
 * (gateway team 2026-12-04): the job starts with startJob(), and each loop over orders, services, subscriptions or
 * queue tasks calls nextItem() at the top of an iteration, so all requests about one order share one ID and the next
 * order gets a new one. Outside a cron job nextItem() does nothing: a click that works through several orders stays
 * one action with one ID.
 */
class TraceId
{
    const HEADER = 'X-Trace-Id';

    /** @var string|null the ID of the current action */
    protected static $current = null;

    /** @var bool a cron job runs: every iteration of its loops is an action of its own */
    protected static $cron = false;

    /** The ID of the current action, made on first use */
    public static function current(): string
    {
        if(self::$current === null)
        {
            self::$current = self::generate();
        }

        return self::$current;
    }

    /** A new action begins: its requests get a new ID */
    public static function begin(): string
    {
        self::$current = self::generate();

        return self::$current;
    }

    /** A cron job begins (Kernel\Console\Command): a new ID, and from now on each nextItem() starts another one */
    public static function startJob(): string
    {
        self::$cron = true;

        return self::begin();
    }

    /** Top of a loop iteration (one order, service, subscription, task): a new ID in a cron job, nothing otherwise */
    public static function nextItem(): void
    {
        if(self::$cron)
        {
            self::begin();
        }
    }

    /**
     * UUID version 7 (RFC 9562): 48 bits Unix time in milliseconds, version 7, 12 random bits, variant 10, 62 random
     * bits - sorts by time, so the gateway's logs list the actions in order
     */
    public static function generate(?int $milliseconds = null): string
    {
        $ms    = $milliseconds ?? (int)floor(microtime(true) * 1000);
        $bytes = substr(pack('J', $ms), 2) . random_bytes(10);

        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x70);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex      = bin2hex($bytes);

        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
    }

    /** a UUID version 7 in the canonical lower-case form */
    public static function isValid(string $id): bool
    {
        return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
    }
}
