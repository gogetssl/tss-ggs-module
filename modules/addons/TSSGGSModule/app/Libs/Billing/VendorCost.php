<?php

namespace TSSGGSModule\App\Libs\Billing;

/**
 * What the reseller pays the vendor for a gateway price: the selling price plus its VAT (DV-07).
 *
 * Every price object of GET /products with a "selling" has "tax": the VAT on that selling price (selling x the
 * account's tax rate, rounded to cents). It is 0 for TheSSLStore accounts, outside the EU and with a validated EU VAT
 * number; otherwise the VAT is part of what the reseller pays, so it is part of the cost the module prices from and
 * compares the selling prices with. An answer without "tax" (an older gateway) counts as 0.
 *
 * An order computes its tax once, on its net total: for several priced parts of one order use total(), which adds
 * the tax on the summed net price (GET /profile billing.tax_rate, BalanceMonitor) instead of adding the per-price tax
 * values, which can differ by a cent.
 */
class VendorCost
{
    /** cost of one price object (selling + tax), null when it has no selling price */
    public static function of($price): ?float
    {
        if(!is_array($price) || !is_numeric($price['selling'] ?? null))
        {
            return null;
        }

        return round((float)$price['selling'] + self::tax($price), 2);
    }

    /** the selling price alone (net of VAT), null when there is none */
    public static function net($price): ?float
    {
        return is_array($price) && is_numeric($price['selling'] ?? null) ? (float)$price['selling'] : null;
    }

    /** the VAT of one price object (0 when the gateway sends none) */
    public static function tax($price): float
    {
        return is_array($price) && is_numeric($price['tax'] ?? null) ? (float)$price['tax'] : 0.0;
    }

    /** the base price object of a term: base.single, else base.wildcard, else the flat price of the term */
    public static function basePrice(array $term): ?array
    {
        foreach([$term['base']['single'] ?? null, $term['base']['wildcard'] ?? null, $term] as $price)
        {
            if(is_array($price) && is_numeric($price['selling'] ?? null))
            {
                return $price;
            }
        }

        return null;
    }

    /** cost of a term's base price (see basePrice()) */
    public static function base(array $term): ?float
    {
        return self::of(self::basePrice($term));
    }

    /** cost of one additional domain of a term: $type 'single' or 'wildcard' */
    public static function san(array $term, string $type): ?float
    {
        return self::of($term['san'][$type] ?? null);
    }

    /**
     * What an order cost the reseller: order.total_amount is net of VAT and order.tax is not filled yet (DV-07), so
     * the tax is added with the account's tax rate (the order computes it once on its net total). A filled
     * order.tax is taken as it is. Without a known rate (the balance check has not run yet) the net amount.
     *
     * @param array|mixed $response the order answer ({order: {total_amount, tax}})
     */
    public static function orderCost($response, $serviceId): float
    {
        $order = isset($response['order']) && is_array($response['order']) ? $response['order'] : [];
        $net   = (float)($order['total_amount'] ?? 0);
        if(is_numeric($order['tax'] ?? null))
        {
            return round($net + (float)$order['tax'], 2);
        }
        $vendor = (string)\WHMCS\Database\Capsule::table('tblhosting')->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->where('tblhosting.id', (int)$serviceId)->value('tblproducts.configoption1');
        $rate   = $vendor !== '' ? BalanceMonitor::taxRate($vendor) : null;

        return $rate ? round($net + round($net * $rate / 100, 2), 2) : $net;
    }

    /**
     * Cost of several priced parts bought in one order: [[price object, quantity], ...]. The tax is computed once on
     * the net total with the account's tax rate; when the rate is not known yet the per-price tax values are added.
     */
    public static function total(array $parts, string $vendor): float
    {
        $net = 0.0;
        $tax = 0.0;
        foreach($parts as [$price, $quantity])
        {
            if(self::net($price) === null || (int)$quantity <= 0)
            {
                continue;
            }
            $net += self::net($price) * (int)$quantity;
            $tax += self::tax($price) * (int)$quantity;
        }
        $rate = BalanceMonitor::taxRate($vendor);
        if($rate !== null)
        {
            $tax = $net * $rate / 100;
        }

        return round($net + round($tax, 2), 2);
    }
}
