<?php

// only through WHMCS: a direct request gets nothing (no output, no error with the server path)
if(!defined('WHMCS'))
{
    http_response_code(403);
    exit;
}


use TSSGGSModule\App\Libs\Subscriptions\AcmeHelpers;
use WHMCS\Database\Capsule;

$hookManager->register(
    function($params) {
        $errors   = [];
        $products = isset($_SESSION['cart']['products']) ? $_SESSION['cart']['products'] : [];

        foreach ($products as $product)
        {
            $pid = isset($product['pid']) ? (int)$product['pid'] : 0;

            // code signing: 2 / 3 years only on an own HSM
            $csError = $pid ? \TSSGGSModule\App\Libs\ProductLines\CodeSigningService::cartError($pid, $product['billingcycle'] ?? '', (array)($product['configoptions'] ?? [])) : null;
            if ($csError)
            {
                $errors[] = \TSSGGSModule\App\Kernel\Lang::text($csError);
                continue;
            }

            if (!$pid)
            {
                continue;
            }

            $sansOptionId = Capsule::table('tblproductconfigoptions')
                ->join('tblproductconfiglinks', 'tblproductconfiglinks.gid', '=', 'tblproductconfigoptions.gid')
                ->where('tblproductconfiglinks.pid', $pid)
                ->where(function($q) {
                    $q->where('tblproductconfigoptions.optionname', 'sans')
                      ->orWhere('tblproductconfigoptions.optionname', 'LIKE', 'sans|%');
                })
                ->value('tblproductconfigoptions.id');

            $wildcardOptionId = Capsule::table('tblproductconfigoptions')
                ->join('tblproductconfiglinks', 'tblproductconfiglinks.gid', '=', 'tblproductconfigoptions.gid')
                ->where('tblproductconfiglinks.pid', $pid)
                ->where(function($q) {
                    $q->where('tblproductconfigoptions.optionname', 'sans_wildcard')
                      ->orWhere('tblproductconfigoptions.optionname', 'LIKE', 'sans_wildcard|%');
                })
                ->value('tblproductconfigoptions.id');

            $configoptions = isset($product['configoptions']) ? $product['configoptions'] : [];
            $sansCount     = ($sansOptionId    && isset($configoptions[$sansOptionId]))    ? (int)$configoptions[$sansOptionId]    : 0;
            $wildcardCount = ($wildcardOptionId && isset($configoptions[$wildcardOptionId])) ? (int)$configoptions[$wildcardOptionId] : 0;

            // single and wildcard names together stay within the product's total
            $totalError = \TSSGGSModule\App\Libs\Products\ProductCatalog::sanTotalError($pid, $sansCount, $wildcardCount);
            if ($totalError)
            {
                $errors[] = $totalError;
                continue;
            }

            if (!AcmeHelpers::isAcmeWhmcsProduct($pid))
            {
                continue;
            }

            if ($sansCount <= 0 && $wildcardCount <= 0)
            {
                // the cart may hold several products: the error names the one to change
                $productName = (string)Capsule::table('tblproducts')->where('id', $pid)->value('name');
                $errors[]    = ($productName !== '' ? htmlspecialchars($productName, ENT_QUOTES, 'UTF-8') . ': ' : '') . \TSSGGSModule\App\Kernel\Lang::text('acme_order_requires_at_least_one_san');
            }
        }

        return $errors;
    },
    1
);
