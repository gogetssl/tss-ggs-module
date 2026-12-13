<?php

namespace TSSGGSModule\App\Libs\Products;

use WHMCS\Database\Capsule;
use TSSGGSModule\App\Libs\Support\GeneralSettings;

/**
 * "Ignore in sync" (Products page, Manage column): imported products the admin set up differently on purpose. The
 * catalogue sync leaves such a product exactly as configured:
 *  - no price update (automatic prices, SAN / wildcard / delivery option prices, keep-margin, raise-below-cost)
 *  - no fix of its configurable options or product settings (nightly fix and the Re-sync button)
 *  - not hidden, retired or shown again by the catalogue sync mode
 *  - nothing about it in the catalogue changes list / e-mail or the below-cost e-mail
 *  - "Fix options" is refused for it
 * Orders keep using the provider's product data. Stored in tbladdonmodules as a JSON list of WHMCS product IDs
 * (setting syncIgnoredProducts), apart from the per-product settings, so saving the product dialog cannot reset it.
 */
class SyncIgnore
{
    const SETTING = 'syncIgnoredProducts';

    /** @var int[]|null */
    protected static $cache = null;

    /** @return int[] */
    public static function ids(): array
    {
        if(self::$cache === null)
        {
            self::$cache = self::parse(Capsule::table('tbladdonmodules')->where('module', 'configuration_TSSGGSModule')->where('setting', self::SETTING)->value('value'));
        }

        return self::$cache;
    }

    /** @return int[] the stored list: positive IDs only, each once, sorted (anything else in the setting is dropped) */
    public static function parse($value): array
    {
        $ids = [];
        foreach((array)json_decode((string)$value, true) as $id)
        {
            $id = is_scalar($id) ? (int)$id : 0;
            if($id > 0)
            {
                $ids[$id] = $id;
            }
        }
        sort($ids);

        return array_values($ids);
    }

    public static function ignored($productId): bool
    {
        return in_array((int)$productId, self::ids(), true);
    }

    /** Sets or clears the flag; true when it changed */
    public static function set($productId, bool $ignore): bool
    {
        $productId = (int)$productId;
        $ids       = self::ids();
        $is        = in_array($productId, $ids, true);
        if($productId <= 0 || $is === $ignore)
        {
            return false;
        }
        $ids = $ignore ? array_merge($ids, [$productId]) : array_values(array_diff($ids, [$productId]));
        sort($ids);
        Capsule::table('tbladdonmodules')->updateOrInsert(['module' => 'configuration_TSSGGSModule', 'setting' => self::SETTING],
            ['value' => json_encode(array_values($ids))]);
        self::$cache = null;
        GeneralSettings::activity('Product #' . $productId . ($ignore ? ' is now ignored by the catalogue sync' : ' is synced again by the catalogue sync'));

        return true;
    }

    /** For tests */
    public static function forget()
    {
        self::$cache = null;
    }
}
