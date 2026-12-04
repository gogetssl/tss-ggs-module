<?php

namespace TSSGGSModule\App\Libs\Support;

/**
 * Trace ID of the gateway requests (M-02, rules of the gateway team 2026-12-04): sent in the X-Trace-Id header as a
 * UUID version 7, one ID per action - not per request. Everything one action asks the gateway (a page load, a click,
 * one AJAX call, one run of a cron job) carries the same ID, so the gateway team can find all requests of that
 * action by one value. The ID is also written with each request in the module log (Logs page).
 *
 * An action is one PHP request; a cron job starts a new ID (begin()), so jobs that run one after another in the same
 * process (RunAll without background start) are told apart.
 */
class TraceId
{
    const HEADER = 'X-Trace-Id';

    /** @var string|null the ID of the current action */
    protected static $current = null;

    /** The ID of the current action, made on first use */
    public static function current(): string
    {
        if(self::$current === null)
        {
            self::$current = self::generate();
        }

        return self::$current;
    }

    /** A new action begins (a cron job): its requests get a new ID */
    public static function begin(): string
    {
        self::$current = self::generate();

        return self::$current;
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
