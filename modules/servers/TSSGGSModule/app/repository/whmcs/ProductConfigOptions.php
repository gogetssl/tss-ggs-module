<?php

namespace TSSGGSModule\Server\app\repository\whmcs;

use TSSGGSModule\Server\app\models\whmcs\ProductConfigOption;

class ProductConfigOptions {
    public static function get($pid, $serviceid, $billingCycle)
    {
        $results = [];
        // a WHMCS function that not every request loads (the client area page of an order threw
        // "Call to undefined function getCartConfigOptions()" and showed only a general error)
        if(!function_exists('getCartConfigOptions') && defined('ROOTDIR') && is_file(ROOTDIR . '/includes/configoptionsfunctions.php'))
        {
            require_once ROOTDIR . '/includes/configoptionsfunctions.php';
        }
        if(!function_exists('getCartConfigOptions'))
        {
            return $results;
        }
        $configuratbleOptions = getCartConfigOptions($pid, [], $billingCycle, $serviceid);
        foreach ($configuratbleOptions as $configuratbleOption)
        {
            if($configuratbleOption['selectedoption'] != 'SAN') continue;

            $configurable = ProductConfigOption::where('id', $configuratbleOption['id'])->first();
            if(isset($configurable->optionname) && !empty($configurable->optionname))
            {
                $optionname = explode('|', $configurable->optionname);
                $results[$optionname[0]] = $configuratbleOption['selectedqty'];
            }

        }
        return $results;
    }

    public static function getOptionIdBySystemName($productId, $systemName)
    {
        return  ProductConfigOption::join('tblproductconfiglinks', 'tblproductconfigoptions.gid', '=', 'tblproductconfiglinks.gid')
            ->select('tblproductconfigoptions.id')
            ->where('tblproductconfiglinks.pid', $productId)
            ->where('tblproductconfigoptions.optionname', 'LIKE',  "$systemName|%")->first()->id;
    }
}
