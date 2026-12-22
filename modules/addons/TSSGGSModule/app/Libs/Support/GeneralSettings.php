<?php

namespace TSSGGSModule\App\Libs\Support;

use TSSGGSModule\App\Repositories\Whmcs\AddonModuleRepository;
use TSSGGSModule\App\Libs\Certificates\IssuedMessage;

/**
 * "General" settings page (client area, messages, logging, lifecycle) with their defaults
 */
class GeneralSettings
{
    const DEFAULTS = [
        // Client area
        'clientSummary'            => true,
        'sidebarTemplates'         => '',
        'expiresSoonDays'          => 30,
        'certificatesByDomain'     => true,
        'sslTools'                 => true,
        // Downloads: the formats offered to clients
        'downloadFormat_zip'       => true,
        'downloadFormat_crt'       => true,
        'downloadFormat_ca'        => true,
        'downloadFormat_fullchain' => true,
        'downloadFormat_nginx'     => true,
        'downloadFormat_apache'    => true,
        'downloadFormat_pkcs7'     => true,
        // Messages
        'processingGuide'          => '',
        'issuedMessage'            => '',
        // "Show this message" of the SSL families (App\Libs\Certificates\IssuedMessage::enabled); their texts are stored per
        // language as issuedMessage_<family>_<language> (App\Libs\Certificates\IssuedMessage::isTextKey)
        'issuedMessageOn_sectigo'  => null,
        'issuedMessageOn_digicert' => null,
        'certificateEmailTemplate' => '',
        'requireAgreement'         => true,
        'agreementText'            => '',    // other certificate authorities (and the fallback text)
        // subscriber agreement of each certificate authority (CertificateService::AUTHORITIES)
        'agreementUrl_sectigo'     => 'https://www.sectigo.com/legal',
        'agreementText_sectigo'    => '',
        'agreementUrl_digicert'    => 'https://www.digicert.com/legal-repository',
        'agreementText_digicert'   => '',
        'agreementUrl_gogetssl'    => 'https://www.gogetssl.com/legal/',
        'agreementText_gogetssl'   => '',
        // Logging
        'whmcsActivityLog'         => true,
        'moduleLog'                => true,
        'certificateLog'           => true,
        'internalLog'              => true,
        'apiLogMode'               => 'changes',
        'eventLog'                 => true,
        'debugServices'            => '',
        'debugUntil'               => 0,
        // Lifecycle
        'terminateCancelsOrder'    => true,
        'clientCancelsAtOnce'      => true,   // false: only with the WHMCS cancellation request (App\Libs\Certificates\ClientCancellation)
        'renewReuseOrderDetails'   => true,   // S/MIME / code signing: a paid renewal orders with the previous details
        // Interface
        'hideInfoMessages'         => false,
        'dashboardPeriod'          => 'month',   // App\Libs\Dashboard\SalesSummary::PERIODS
        // Orders
        'defaultWebServer'         => '',     // legacy free text (migrated TSS setting), still sent when set
        'useDefaultWebServer'      => true,   // true: clients are not asked for their web server
        'dcvScopeChoice'           => false,  // GW-010: clients choose the DCV scope of TheSSLStore DigiCert orders (App\Libs\Certificates\DcvScope)
        // a renewal paid but still "Payment Pending" at the deadline: days to wait for it to clear (0 = treat it as
        // unpaid). Certificates wait by default - the renewal is ordered only once paid; subscriptions do not - the
        // vendor renews and charges for them on its own (App\Libs\Billing\RenewalPolicy::pendingWait)
        'pendingPaymentWaitCertificate'  => 14,
        'pendingPaymentWaitSubscription' => 0,
        // Pricing
        'keepMarginOnSync'         => false,
        'belowCostEmail'           => true,
        // Catalogue sync (App\Libs\Products\CatalogueSync): what the daily sync changes by itself, and the e-mail of the changes
        'catalogueSyncMode'        => 'alterations',
        'catalogueChangesEmail'    => true,
        // AutoInstall report to the administrators (App\Libs\AutoInstall\AutoInstallReport), daily, only when there is something new
        'autoInstallReportEmail'   => true,
        // Finance (App\Libs\Billing\FinancePolicy)
        'minProfit'                => 0,
        'termMarginStep'           => 0,
        'priceRounding'            => 'none',
        'belowCostAction'          => 'notify',
        'renewalPriceMode'         => 'never',
        'renewalPriceClientEmail'  => false,
        'renewalPriceEmailText'    => '',
        'rateSource'               => 'manual',
        'currencyBuffer'           => 0,
        'balanceAlert'             => true,
        'balanceAlertSent'         => 0,
        // low balance warning (App\Libs\Billing\BalanceMonitor): amount per vendor account (0 = off), last check per vendor
        'balanceThresholdTss'      => 0,
        'balanceThresholdGgs'      => 0,
        'balanceInfo'              => [],
        // instant updates from GoGetSSL (App\Libs\Certificates\InstantUpdates): [url, ids => [event => webhook ID], at]
        'webhooks'                 => [],

        'openCorporatesToken'      => '',     // LEI order form company search (stored encrypted, App\Libs\ProductLines\LeiCompanySearch)
    ];

    protected static $settings;

    public static function all()
    {
        if(self::$settings === null)
        {
            $configuration  = (new AddonModuleRepository())->getModuleConfiguration();
            $saved          = isset($configuration['generalSettings']) && is_array($configuration['generalSettings']) ? $configuration['generalSettings'] : [];
            // the client messages: HTML, also when stored encoded before 1.15.3 (App\Libs\Support\MessageHtml)
            self::$settings = MessageHtml::read(array_merge(self::DEFAULTS, $saved));
        }

        return self::$settings;
    }

    public static function get($key)
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : null;
    }

    public static function enabled($key)
    {
        $value = self::get($key);

        return $value === true || $value === 1 || $value === '1' || $value === 'on' || $value === 'true';
    }

    /**
     * The settings of this store among posted data: the DEFAULTS keys and the per language texts of the issued message
     */
    public static function pick(array $data)
    {
        $picked = array_intersect_key($data, self::DEFAULTS);
        foreach($data as $key => $value)
        {
            if(IssuedMessage::isTextKey($key))
            {
                $picked[$key] = $value;
            }
        }

        return $picked;
    }

    public static function save(array $data)
    {
        // merged into the stored settings: the settings are spread over several pages, each saves its own part
        $configuration = (new AddonModuleRepository())->getModuleConfiguration();
        $stored        = isset($configuration['generalSettings']) && is_array($configuration['generalSettings']) ? $configuration['generalSettings'] : [];
        (new AddonModuleRepository())->saveGeneralSettings(array_merge($stored, self::pick($data)));
        self::$settings = null;
    }

    /**
     * WHMCS activity log entry - can be turned off on the settings page
     */
    public static function activity($message, $userId = 0)
    {
        if(self::enabled('whmcsActivityLog') && function_exists('logActivity'))
        {
            \logActivity(Edition::name() . ': ' . $message, (int)$userId);
        }
    }
}
