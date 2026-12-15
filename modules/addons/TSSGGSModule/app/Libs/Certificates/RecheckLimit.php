<?php

namespace TSSGGSModule\App\Libs\Certificates;

use WHMCS\Database\Capsule;

/**
 * How often the certificate authority may be asked to check the domain validation again.
 *
 * A check asked through the API makes the authority look once, right away. After that it does not look again for
 * about an hour, whatever is asked (seen with Sectigo, 2026-12-14): a second request in that hour is lost, and one
 * sent before the validation file / DNS record is in place uses up the only look of that hour. So one request per
 * order and hour, for the client's button and the administrator's alike.
 *
 * The time of the last request is kept on the service (Requests row "validationRecheck") together with the vendor
 * order it was made for: a new order of the same service starts without a limit.
 */
class RecheckLimit
{
    const NAME = 'validationRecheck';

    /** seconds between two requests for the same order */
    const EVERY = 3600;

    /** minutes until the next request may be sent, 0 = now */
    public static function minutesLeft(int $last, int $now): int
    {
        if($last <= 0 || $now < $last || $now - $last >= self::EVERY)
        {
            return 0;
        }

        return (int)ceil((self::EVERY - ($now - $last)) / 60);
    }

    /** minutes since the last request (shown with the refusal) */
    public static function minutesAgo(int $last, int $now): int
    {
        return max(1, (int)floor(($now - $last) / 60));
    }

    /** the time of the last request for this vendor order, 0 when none */
    public static function last(int $serviceId, $remoteId): int
    {
        $row = Capsule::table('Requests')->where('serviceid', $serviceId)->where('name', self::NAME)->orderBy('id', 'desc')->first();
        if(!$row || empty($row->request))
        {
            return 0;
        }
        $data = json_decode((string)$row->request, true);
        if(!is_array($data) || (string)($data['order'] ?? '') !== (string)$remoteId)
        {
            return 0;
        }

        return (int)($data['at'] ?? 0);
    }

    public static function mark(int $serviceId, $remoteId, ?int $now = null): void
    {
        $now  = $now ?: time();
        $data = json_encode(['order' => (string)$remoteId, 'at' => $now]);
        $date = date('Y-m-d H:i:s', $now);
        $set  = Capsule::table('Requests')->where('serviceid', $serviceId)->where('name', self::NAME);
        if($set->exists())
        {
            $set->update(['request' => $data, 'updated_at' => $date]);

            return;
        }
        Capsule::table('Requests')->insert(['serviceid' => $serviceId, 'name' => self::NAME, 'request' => $data, 'created_at' => $date, 'updated_at' => $date]);
    }

    /** [minutes left, minutes ago] of this order: [0, 0] when a request may be sent now */
    public static function state(int $serviceId, $remoteId, ?int $now = null): array
    {
        $now  = $now ?: time();
        $last = self::last($serviceId, $remoteId);
        $left = self::minutesLeft($last, $now);

        return $left > 0 ? [$left, self::minutesAgo($last, $now)] : [0, 0];
    }
}
