<?php

namespace TSSGGSModule\App\Repositories\Whmcs;

use TSSGGSModule\App\Models\Whmcs\Product;

class ProductRepository
{
    protected $configOptions = [
        'configoption1' => 'provider',
        'configoption2' => 'product_id',
        'configoption3' => 'brand',
        'configoption4' => 'validation',
        'configoption5' => 'dcv', // allowed method validation
        'configoption6' => 'price_auto', // on/off
        'configoption7' => 'included_san',
        'configoption8' => 'included_san_wildcard',
        'configoption9' => 'category'
    ];

    public function getProductConfiguration($productId)
    {
        $product = Product::where('id', $productId)->first()->toArray();
        $results = [];
        foreach ($product as $key => $value) {
            if (array_key_exists($key, $this->configOptions)) {
                $results[$this->configOptions[$key]] = $value;
            }
        }
        // the validation methods the provider offers now, not the ones saved at import (DV-34)
        if(isset($results['dcv']))
        {
            $results['dcv'] = \TSSGGSModule\App\Libs\Products\ProductDcv::methods($results);
        }
        return $results;
    }

    /**
     * The configuration a NEW vendor order of the product is built from: a discontinued product with a replacement
     * (App\Libs\Products\ProductReplacement) is ordered as the replacement - its product ID and validation methods.
     * Existing orders (reissue, validation, status) keep getProductConfiguration().
     */
    public function forNewOrder($productId)
    {
        $results     = $this->getProductConfiguration($productId);
        $replacement = \TSSGGSModule\App\Libs\Products\ProductReplacement::remoteId((int)$productId);
        if($replacement !== null)
        {
            $results['replaced_product_id'] = $results['product_id'];
            $results['product_id']          = $replacement;
            if(isset($results['dcv']))
            {
                $results['dcv'] = \TSSGGSModule\App\Libs\Products\ProductDcv::methods($results);
            }
        }

        return $results;
    }

    public function updateProductConfiguration($productId, $data)
    {
        $update = [];
        foreach ($data as $key => $value) {
            $new_key = array_search ($key, $this->configOptions);
            if ($new_key !== false) {
                $update[$new_key] = $value;
            }
        }

        Product::where('id', $productId)->update($update);

        return true;
    }

    public function countProducts()
    {
        return Product::where('servertype', 'TSSGGSModule')->count();
    }

    public function createProduct($name, $description, $gid, $pricing = [])
    {
        // every imported product: "Automatically setup the product as soon as the first payment is received"
        $postData = [
            'type' => 'other',
            'gid' => $gid,
            'name' => $name,
            'description' => $description,
            'hidden' => '',
            'module' => 'TSSGGSModule',
            'autosetup' => 'payment',
        ];

        if(empty($pricing))
        {
            $postData['paytype'] = 'free';
        }
        else
        {
            $postData['paytype'] = 'recurring';
            $postData['pricing'] = $pricing;
        }

        $results = localAPI('AddProduct', $postData);

        if(isset($results['result']) && $results['result'] == 'success')
        {
            return $results['pid'];
        }

        return false;
    }

}
