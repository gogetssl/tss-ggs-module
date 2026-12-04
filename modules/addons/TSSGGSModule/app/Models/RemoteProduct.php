<?php

namespace TSSGGSModule\App\Models;

use TSSGGSModule\App\Libs\Products\CatalogueSync;
use TSSGGSModule\App\Libs\Support\Helpers;
use TSSGGSModule\App\Libs\Products\ProductCatalog;
use TSSGGSModule\App\Models\Whmcs\Product;

class RemoteProduct extends Model
{

    public    $timestamps = true;
    protected $table      = 'RemoteProducts';
    protected $fillable   = ['remoteId', 'name', 'description', 'vendor', 'brand', 'validation', 'category', 'rawData'];
    protected $primaryKey = 'id';

    protected $casts = [
        'rawData' => 'array'
    ];

    static public function synchronize()
    {
        $configuredApis = Helpers::getConfiguredApis();

        $failure = null;
        foreach($configuredApis as $vendor => $api)
        {
            // one vendor being down must not stop the product list of the other
            try
            {
                $remoteProducts = $api->getProducts();
            }
            catch(\Throwable $e)
            {
                $failure = $e;
                continue;
            }
            $returnedIds    = [];
            // the stored copies, compared with the new list before they are overwritten (catalogue changes, M-16);
            // nothing stored yet = the first sync of this provider: it becomes the baseline, nothing is reported
            $before   = CatalogueSync::before($vendor);
            $baseline = !$before;

            foreach($remoteProducts as $remoteProductData)
            {
                $remoteId      = $remoteProductData['id'];
                // SANs the vendor lists but can not deliver yet are left out (ProductCatalog::SINGLE_DOMAIN)
                $remoteProductData = ProductCatalog::adjustRemote((string)$vendor, (string)$remoteId, (array)$remoteProductData);
                $returnedIds[] = (string)$remoteId;
                $model    = self::where('remoteId', $remoteId)->where('vendor', $vendor)->first();

                if(!$model)
                {
                    $model           = new self();
                    $model->remoteId = $remoteProductData['id'];
                    $model->vendor   = $vendor; //GGS or TSS
                }

                $model->name        = $remoteProductData['label'] ?: '';
                $model->description = $remoteProductData['description'] ?: '';
                $model->brand       = $remoteProductData['brand'] ?: '';
                $model->validation  = $remoteProductData['validation'] ?: '';
                $model->category    = $remoteProductData['category'] ?: '';
                $model->rawData     = $remoteProductData;
                $model->save();

                // the WHMCS products keep the provider's current validation methods (DV-34)
                try
                {
                    \TSSGGSModule\App\Libs\Products\ProductDcv::refreshSaved((string)$vendor, (string)$remoteId, $remoteProductData);
                }
                catch(\Throwable $e)
                {
                }

                CatalogueSync::compare($vendor, $model, $before[(string)$remoteId] ?? null, (array)$remoteProductData, $baseline);
            }

            // Products the gateway no longer offers get a "Removed by the gateway" badge on the Products page - unless
            // the list looks incomplete (far fewer products than before), which is reported instead
            if($returnedIds && CatalogueSync::listComplete($vendor, $before, $returnedIds))
            {
                ProductCatalog::markMissing($vendor, $returnedIds);
            }
        }

        // reported after the other vendors were handled
        if($failure)
        {
            throw $failure;
        }
    }

    static public function isSynchronized($vendor = '')
    {
        if($vendor)
        {
            return (bool)self::where('vendor', $vendor)->first();
        }
        else
        {
            return (bool)self::first();
        }
    }

    public function getWhmcsProduct()
    {
        $whmcsProduct = Product::where('servertype', 'TSSGGSModule')
                               ->where('configoption1', $this->vendor)
                               ->where('configoption2', $this->remoteId)
                               ->first();

        return $whmcsProduct ?: false;
    }
}
