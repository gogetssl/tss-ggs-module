<?php

namespace TSSGGSModule\App\Libs\Products;

use TSSGGSModule\App\Libs\Certificates\CertificateService;
use TSSGGSModule\App\Libs\Support\GeneralSettings;
use TSSGGSModule\App\Models\RemoteProduct;
use TSSGGSModule\App\Models\Whmcs\AddonModule;
use WHMCS\Database\Capsule;

/**
 * Replacement of a discontinued product (M-06): the vendor product the module orders instead when a service of a
 * discontinued WHMCS product is renewed or configured. The client keeps the WHMCS product and its price; only the
 * order placed at the vendor changes.
 *
 * Stored in tbladdonmodules as "replacement_<pid>" (the vendor product's remote ID), apart from ProductSettings,
 * whose save() keeps only its own keys. Used only while the product is discontinued and the replacement is still
 * sold by the same vendor in the same category.
 */
class ProductReplacement
{
    const SETTING = 'replacement_';

    /** @return string the stored replacement (remote ID), '' = none */
    public static function stored(int $productId): string
    {
        return (string)AddonModule::where('module', 'configuration_TSSGGSModule')->where('setting', self::SETTING . $productId)->value('value');
    }

    /** @param string $remoteId '' removes the replacement */
    public static function save(int $productId, string $remoteId): void
    {
        $remoteId = trim($remoteId);
        $before   = self::stored($productId);
        if($remoteId === $before)
        {
            return;
        }
        if($remoteId === '')
        {
            AddonModule::where('module', 'configuration_TSSGGSModule')->where('setting', self::SETTING . $productId)->delete();
            GeneralSettings::activity('Product #' . $productId . ': replacement product removed (was ' . $before . ')');

            return;
        }
        if(!isset(self::candidates($productId)[$remoteId]))
        {
            throw new \RuntimeException('replacementNotAllowed');
        }
        AddonModule::updateOrInsert(['module' => 'configuration_TSSGGSModule', 'setting' => self::SETTING . $productId], ['value' => $remoteId]);
        GeneralSettings::activity('Product #' . $productId . ': renewals are ordered as ' . $remoteId . ' (replacement of the discontinued product)');
    }

    /**
     * The vendor product a new order of the WHMCS product is placed for: the replacement while the product is
     * discontinued and the replacement is usable, otherwise null (order the product itself)
     */
    public static function remoteId(int $productId): ?string
    {
        $remoteId = self::stored($productId);
        if($remoteId === '' || !ProductCatalog::isDiscontinued($productId))
        {
            return null;
        }
        $product = Capsule::table('tblproducts')->where('id', $productId)->first(['configoption1', 'configoption2', 'configoption9']);
        if(!$product || $remoteId === (string)$product->configoption2)
        {
            return null;
        }
        $remote = RemoteProduct::where('vendor', $product->configoption1)->where('remoteId', $remoteId)->first();

        return $remote && self::usable((array)$remote->rawData, (string)$remote->category, (string)($product->configoption9 ?: 'tls')) ? $remoteId : null;
    }

    /** certificate log and activity log: the order was placed as the replacement */
    public static function logOrdered(int $serviceId, string $replaced, string $replacement): void
    {
        $text = 'Ordered as ' . $replacement . ', the replacement of the discontinued product ' . $replaced;
        try
        {
            CertificateService::event($serviceId, 'info', '[Renewal] ' . $text);
            GeneralSettings::activity('Service #' . $serviceId . ': ' . $text);
        }
        catch(\Throwable $e)
        {
            // the order is placed: a log failure must not report it as failed
        }
    }

    /** the replacement is still sold and in the product's category */
    public static function usable(array $raw, string $category, string $productCategory): bool
    {
        return empty($raw['missing_since']) && strtolower($category) === strtolower($productCategory);
    }

    /**
     * Vendor products that can replace the WHMCS product: same vendor and category, still sold, importable; the same
     * brand and validation first.
     *
     * @return array remote ID => ['name', 'brand', 'validation', 'cost12' (reseller cost of 12 months, null = not sold for 12),
     *               'mismatches' (see mismatches())]
     */
    public static function candidates(int $productId): array
    {
        $product = Capsule::table('tblproducts')->where('id', $productId)->first(['configoption1', 'configoption2', 'configoption9']);
        if(!$product)
        {
            return [];
        }
        $category = (string)($product->configoption9 ?: 'tls');
        $own      = RemoteProduct::where('vendor', $product->configoption1)->where('remoteId', $product->configoption2)->first();
        $ownRaw   = $own ? (array)$own->rawData : [];
        $brand    = $own ? strtolower((string)$own->brand) : '';
        $level    = $own ? strtoupper((string)$own->validation) : '';

        $list = [];
        foreach(RemoteProduct::where('vendor', $product->configoption1)->get() as $remote)
        {
            if((string)$remote->remoteId === (string)$product->configoption2 || !self::usable((array)$remote->rawData, (string)$remote->category, $category)
               || !ProductCatalog::importable($remote))
            {
                continue;
            }
            $rank = (strtoupper((string)$remote->validation) === $level ? 0 : 2) + (strtolower((string)$remote->brand) === $brand ? 0 : 1);
            $list[(string)$remote->remoteId] = [
                'rank'       => $rank,
                'name'       => html_entity_decode((string)$remote->name, ENT_QUOTES, 'UTF-8'),
                'brand'      => html_entity_decode((string)$remote->brand, ENT_QUOTES, 'UTF-8'),
                'validation' => (string)$remote->validation,
                'cost12'     => self::cost((array)$remote->rawData, 12),
                'mismatches' => self::mismatches($ownRaw, (array)$remote->rawData),
            ];
        }
        uasort($list, function($a, $b) {
            return [$a['rank'], $a['name']] <=> [$b['rank'], $b['name']];
        });

        return $list;
    }

    /**
     * What the client may notice when the replacement is ordered instead of the product: each difference as
     * code => parameters (texts in the language file, admin.products.replacement_<code>)
     */
    public static function mismatches(array $old, array $new): array
    {
        $result = [];
        $oldLevel = strtoupper((string)($old['validation'] ?? ''));
        $newLevel = strtoupper((string)($new['validation'] ?? ''));
        if($oldLevel !== '' && $newLevel !== '' && $oldLevel !== $newLevel)
        {
            $result['validation'] = ['from' => $oldLevel, 'to' => $newLevel];
        }
        if(!empty($old['common_name']['wildcard_allowed']) && empty($new['common_name']['wildcard_allowed']))
        {
            $result['wildcard'] = [];
        }
        if(!empty($old['san']['single_allowed']) && empty($new['san']['single_allowed']))
        {
            $result['san'] = [];
        }
        elseif((int)($old['san']['max'] ?? 0) > (int)($new['san']['max'] ?? 0) && !empty($new['san']['single_allowed']))
        {
            $result['san_max'] = ['from' => (int)$old['san']['max'], 'to' => (int)($new['san']['max'] ?? 0)];
        }
        if(!empty($old['san']['wildcard_allowed']) && empty($new['san']['wildcard_allowed']))
        {
            $result['san_wildcard'] = [];
        }
        $missing = array_values(array_diff(self::terms($old), self::terms($new)));
        if($missing && self::terms($new))
        {
            $result['terms'] = ['months' => implode(', ', $missing)];
        }

        return $result;
    }

    /** @return int[] the terms (months) the vendor product is sold for */
    public static function terms(array $raw): array
    {
        $terms = [];
        foreach((array)($raw['prices'] ?? []) as $price)
        {
            if(isset($price['term']))
            {
                $terms[] = (int)$price['term'];
            }
        }
        sort($terms);

        return array_values(array_unique($terms));
    }

    /** reseller cost of the base certificate for the term, null when not sold for it */
    public static function cost(array $raw, int $term): ?float
    {
        foreach((array)($raw['prices'] ?? []) as $price)
        {
            if((int)($price['term'] ?? 0) === $term && isset($price['base']['single']['selling']))
            {
                return (float)$price['base']['single']['selling'];
            }
        }

        return null;
    }
}
