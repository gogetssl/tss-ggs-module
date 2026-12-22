<?php

namespace TSSGGSModule\App\Libs\Subscriptions;

use TSSGGSModule\Server\app\models\whmcs\SSL;
use TSSGGSModule\App\Models\AisSubscription;
use TSSGGSModule\App\Models\RemoteProduct;
use TSSGGSModule\App\Models\Whmcs\Product;
use TSSGGSModule\App\Libs\Support\Helpers;

class AisHelpers
{
    public static function isAisWhmcsProduct($whmcsProductId)
    {
        $product = Product::find($whmcsProductId);
        if(!$product || empty($product->configoption2))
        {
            return false;
        }

        $remoteProduct = RemoteProduct::where('remoteId', $product->configoption2)->first();

        return $remoteProduct && strtolower((string)$remoteProduct->category) === 'ais';
    }

    /** install methods of a Plan + Automate subscription */
    const METHOD_AUTOINSTALL = 'autoinstall';
    const METHOD_ACME        = 'acme';

    /**
     * The client can switch the method of a placed subscription: PUT /certificates/ais/{item}/installation-method
     * (gateway, 2026-11-20). TheSSLStore switches at once; GoGetSSL applies it within a few minutes - until then the
     * details report the requested method with autoinstall.status "pending", and the ACME account appears once it is
     * registered.
     */
    const METHOD_SWITCH_AVAILABLE = true;

    /**
     * The method chosen on the order form: the gateway still ignores a method on a new order (2026-11-20), so the form
     * offers no choice - the client switches after the order instead.
     */
    const METHOD_ON_ORDER = false;

    /** the module's method => the gateway's installation_method */
    const GATEWAY_METHODS = [self::METHOD_AUTOINSTALL => 'ais', self::METHOD_ACME => 'acme'];


    /** a placed AutoInstall SSL subscription, still open, that lacks one of its sign-in links */
    public static function needsSsoLinks($subscription)
    {
        if(!$subscription || (int)$subscription->ais_item_id <= 0 || (string)$subscription->install_method === self::METHOD_ACME)
        {
            return false;
        }
        if(in_array(strtolower((string)$subscription->status), SubscriptionState::CLOSED, true))
        {
            return false;
        }

        return (string)$subscription->login_sso_link === '' || (string)$subscription->manage_sso_link === '';
    }

    /** the links of an answer of GET /certificates/ais/{item}/sso-link (http(s) URLs only), keyed by the stored field */
    public static function ssoLinksFrom(array $answer)
    {
        $links = [];
        foreach(['login_sso_link', 'manage_sso_link'] as $field)
        {
            $link = trim((string)($answer[$field] ?? ''));
            if($link !== '' && preg_match('~^https?://~i', $link))
            {
                $links[$field] = $link;
            }
        }

        return $links;
    }

    public static function refreshAisDetails($serviceId)
    {
        $subscription = AisSubscription::getByServiceId($serviceId);

        if(!$subscription || (int)$subscription->ais_item_id <= 0)
        {
            return;
        }

        $wasUnpaid = SubscriptionState::renewalUnpaid($subscription);
        $api       = Helpers::getApiByServiceId($serviceId);
        $details   = $api->getAisDetails((int)$subscription->ais_item_id);

        $orderStatus = isset($details['order']['status']) ? $details['order']['status'] : $subscription->status;
        $items       = isset($details['items']) && is_array($details['items']) ? $details['items'] : [];
        $firstItem   = isset($items[0]) ? (array)$items[0] : [];
        $autoinstall = isset($firstItem['autoinstall']) ? (array)$firstItem['autoinstall'] : [];
        $subData     = isset($firstItem['subscription']) ? (array)$firstItem['subscription'] : [];

        $subscription->status             = $orderStatus;
        // shown as links on the client page: only web addresses (never javascript: or data:)
        $webLink = function($link) {
            return is_string($link) && preg_match('~^https?://~i', $link) ? $link : '';
        };
        $subscription->login_sso_link     = isset($autoinstall['login_sso_link'])  ? $webLink($autoinstall['login_sso_link'])  : $subscription->login_sso_link;
        $subscription->manage_sso_link    = isset($autoinstall['manage_sso_link']) ? $webLink($autoinstall['manage_sso_link']) : $subscription->manage_sso_link;
        $subscription->autoinstall_status = isset($autoinstall['status'])          ? $autoinstall['status']          : $subscription->autoinstall_status;
        $subscription->period_start       = isset($subData['begin'])        ? ($subData['begin'] ?: null)        : $subscription->period_start;
        $subscription->period_end         = isset($subData['next_renewal']) ? ($subData['next_renewal'] ?: null) : $subscription->period_end;
        $subscription->renewal_date       = isset($subData['next_renewal']) ? ($subData['next_renewal'] ?: null) : $subscription->renewal_date;
        // auto-renewal off (here or at the vendor): the gateway gives the end of the period instead of a renewal date
        if(empty($subData['next_renewal']) && !empty($subData['end']))
        {
            $subscription->period_end = $subData['end'];
            $subscription->auto_renew = 0;
        }
        if(in_array(strtolower((string)$orderStatus), SubscriptionState::CLOSED, true))
        {
            $subscription->auto_renew = 0;
        }
        // the method the vendor reports (none reported: AutoInstall SSL, the default)
        $method = strtolower((string)($firstItem['install_method'] ?? ($autoinstall['installation_method'] ?? '')));
        $subscription->install_method = strpos($method, 'acme') !== false ? self::METHOD_ACME : self::METHOD_AUTOINSTALL;
        // switched to ACME: the ACME account the client's ACME client registers with
        $account = isset($firstItem['account']) ? (array)$firstItem['account'] : [];
        if($account)
        {
            $subscription->acme_account_id = isset($account['id']) ? (string)$account['id'] : $subscription->acme_account_id;
            $subscription->eab_kid         = isset($account['eab_mac_id']) ? (string)$account['eab_mac_id'] : $subscription->eab_kid;
            $subscription->eab_hmac_key    = isset($account['eab_mac_key']) ? (string)$account['eab_mac_key'] : $subscription->eab_hmac_key;
            $subscription->server_url      = isset($account['server_url']) ? (string)$account['server_url'] : $subscription->server_url;
            $accountStatus                 = SubscriptionState::accountStatus($firstItem);
            $subscription->account_status  = $accountStatus !== '' ? $accountStatus : $subscription->account_status;
        }
        // the sign-in links: TheSSLStore gives them only through the SSO call, GoGetSSL once the installation is set up
        if(self::needsSsoLinks($subscription))
        {
            try
            {
                $links = self::ssoLinksFrom((array)$api->getAisSsoLink((int)$subscription->ais_item_id));
                foreach($links as $field => $link)
                {
                    $subscription->{$field} = $link;
                }
            }
            catch(\Exception $e)
            {
                // not set up yet (GoGetSSL GGS-3) or not available: the next refresh asks again
            }
        }
        $subscription->save();
        SubscriptionState::reportUnpaidRenewal($serviceId, $wasUnpaid, $subscription);

        $sslOrder = SSL::getByServiceId($serviceId);
        if($sslOrder)
        {
            $sslOrder->status = ($orderStatus === 'active') ? 'Completed' : 'Configuration Submitted';
            $sslOrder->setSSLStatus($orderStatus);
            $sslOrder->save();
        }
    }
}
