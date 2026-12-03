<?php

namespace TSSGGSModule\App\Libs\Products;

use TSSGGSModule\App\Models\RemoteProduct;

/**
 * The validation (DCV) methods a product offers now. The list is saved on the WHMCS product when it is imported
 * (configoption5) but the provider changes it: TheSSLStore Sectigo no longer takes dns-txt and DigiCert no longer takes
 * https at ordering (DV-18, DV-34), and an old saved list then offers a method the order is refused for. So the
 * current list of the product list (RemoteProducts, refreshed by the product sync) wins; the saved one is the
 * fallback when the product is not in the list (yet).
 */
class ProductDcv
{
    /** @var array<string, string|null> current lists by "VENDOR|productId" for this request */
    protected static $current = [];

    /**
     * The methods as the comma separated list the module stores ("email,dns-cname,http").
     *
     * @param array $config product configuration: provider, product_id, dcv (the saved list)
     */
    public static function methods(array $config): string
    {
        $current = self::current((string)($config['provider'] ?? ''), (string)($config['product_id'] ?? ''));

        return self::pick($current, (string)($config['dcv'] ?? ''));
    }

    /** the current list when there is one, else the saved one */
    public static function pick(?string $current, string $saved): string
    {
        return $current !== null && $current !== '' ? $current : $saved;
    }

    /** the product list's "dcv" as the stored string, null when it has none */
    public static function fromRaw($raw): ?string
    {
        $dcv = is_array($raw) ? ($raw['dcv'] ?? null) : null;
        if(!is_array($dcv))
        {
            return null;
        }
        $dcv = array_values(array_filter(array_map(function($m) {
            return strtolower(trim((string)$m));
        }, $dcv), 'strlen'));

        return $dcv ? implode(',', $dcv) : null;
    }

    /** the current list of a product of the product list, null when unknown */
    protected static function current(string $vendor, string $productId): ?string
    {
        if($vendor === '' || $productId === '')
        {
            return null;
        }
        $key = strtoupper($vendor) . '|' . $productId;
        if(!array_key_exists($key, self::$current))
        {
            try
            {
                $model = RemoteProduct::where('vendor', strtoupper($vendor))->where('remoteId', $productId)->first();
                self::$current[$key] = $model ? self::fromRaw($model->rawData) : null;
            }
            catch(\Throwable $e)
            {
                self::$current[$key] = null;
            }
        }

        return self::$current[$key];
    }

    /**
     * The product sync keeps the saved lists of the WHMCS products of $vendor / $productId up to date, so the admin
     * sees what the order form offers.
     */
    public static function refreshSaved(string $vendor, string $productId, $raw): void
    {
        $current = self::fromRaw($raw);
        if($current === null)
        {
            return;
        }
        self::$current[strtoupper($vendor) . '|' . $productId] = $current;
        \WHMCS\Database\Capsule::table('tblproducts')->where('servertype', 'TSSGGSModule')
            ->where('configoption1', strtoupper($vendor))->where('configoption2', $productId)
            ->where('configoption5', '<>', $current)
            ->update(['configoption5' => $current]);
    }
}
