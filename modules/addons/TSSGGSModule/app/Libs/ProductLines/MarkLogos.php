<?php

namespace TSSGGSModule\App\Libs\ProductLines;

use TSSGGSModule\App\Libs\Certificates\CertificateService;
use TSSGGSModule\App\Libs\Support\Edition;
use WHMCS\Database\Capsule;

/**
 * The logo of a mark certificate (VMC / CMC): the SVG the client uploaded on the enrolment page, as the gateway sends
 * it in the order details (items[].mark.logo, SVG markup). One row per service in the module's MarkLogos table, kept
 * apart from the order data (that is read and rewritten on every refresh); written only when the logo changed.
 *
 * An SVG can carry scripts: it is never put into a page as markup - only as an <img> data: URI (no script runs in an
 * image) or as a file to download.
 */
class MarkLogos
{
    /** BIMI allows 32 KB; anything much larger is not a logo */
    const MAX_BYTES = 65536;

    public static function table()
    {
        return Edition::table('MarkLogos');
    }

    /**
     * Stores the logo of the service when it is new or changed
     *
     * @return bool whether it was written
     */
    public static function save($serviceId, $orderId, $svg)
    {
        $svg = trim((string)$svg);
        if($svg === '' || !Capsule::schema()->hasTable(self::table()))
        {
            return false;
        }
        if(strlen($svg) > self::MAX_BYTES || stripos($svg, '<svg') === false)
        {
            CertificateService::event((int)$serviceId, 'error', 'Mark certificate logo not stored: ' . (strlen($svg) > self::MAX_BYTES ? 'larger than ' . self::MAX_BYTES . ' bytes' : 'not an SVG image'));

            return false;
        }

        $hash = hash('sha256', $svg);
        $row  = Capsule::table(self::table())->where('service_id', (int)$serviceId)->first(['sha256']);
        if($row && $row->sha256 === $hash)
        {
            return false;
        }

        Capsule::table(self::table())->updateOrInsert(['service_id' => (int)$serviceId], [
            'order_id'   => (int)$orderId,
            'svg'        => $svg,
            'sha256'     => $hash,
            'source'     => 'gateway',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        CertificateService::event((int)$serviceId, 'info', 'Mark certificate logo ' . ($row ? 'updated' : 'stored') . ' (' . strlen($svg) . ' bytes)');

        return true;
    }

    /** the stored SVG markup of the service, '' when there is none */
    public static function svg($serviceId)
    {
        if(!Capsule::schema()->hasTable(self::table()))
        {
            return '';
        }

        return (string)Capsule::table(self::table())->where('service_id', (int)$serviceId)->value('svg');
    }

    /** the logo as a data: URI for an <img> (or a download link), '' when there is none */
    public static function dataUri($serviceId)
    {
        $svg = self::svg($serviceId);

        return $svg !== '' ? 'data:image/svg+xml;base64,' . base64_encode($svg) : '';
    }

    /** the service is deleted: its logo goes with it */
    public static function delete($serviceId)
    {
        if(Capsule::schema()->hasTable(self::table()))
        {
            Capsule::table(self::table())->where('service_id', (int)$serviceId)->delete();
        }
    }
}
