<?php

namespace TSSGGSModule\Server\app\Client\Parts;

use TSSGGSModule\Server\app\models\whmcs\Client;
use TSSGGSModule\Server\app\models\whmcs\Order;
use TSSGGSModule\Server\app\models\whmcs\Product;
use TSSGGSModule\Server\app\models\whmcs\Service;
use TSSGGSModule\Server\app\models\whmcs\SSL;
use TSSGGSModule\Server\app\repository\whmcs\Domain;
use TSSGGSModule\Server\app\services\SSLStepThree;
use TSSGGSModule\Server\Text;
use TSSGGSModule\Server\ClientArea;
use TSSGGSModule\App\Libs\AutoInstall\AutoInstallHelpers;
use TSSGGSModule\App\Libs\Certificates\CertificateService;
use TSSGGSModule\App\Libs\AutoInstall\Cpanel;
use TSSGGSModule\App\Libs\Products\SslProductHelpers;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use TSSGGSModule\App\Models\RemoteProduct;
use TSSGGSModule\App\Repositories\Whmcs\AddonModuleRepository;
use TSSGGSModule\App\Repositories\Whmcs\ProductRepository;
use TSSGGSModule\App\Libs\Certificates\ClientOrganizations;
use WHMCS\Database\Capsule;

/**
 * SSL certificate order form (configuration) and its submission.
 * Part of the client area controller (clientarea\home): the methods keep their names, so the page URLs are unchanged.
 */
trait SslConfigurationActions
{
    private function getSslApiForProduct($packageId)
    {
        $configProduct = (new ProductRepository())->getProductConfiguration($packageId);
        $addonConfig   = (new AddonModuleRepository())->getModuleConfiguration();

        return SSLTrustCenterApi::forVendor($configProduct['provider'], $configProduct['category']);
    }

    private function getSslConfigurationSettings($params)
    {
        $configProduct = (new ProductRepository())->forNewOrder($params['packageid']);
        $addonConfig   = (new AddonModuleRepository())->getModuleConfiguration();
        $sslSettings   = isset($addonConfig['sslSettings']) && is_array($addonConfig['sslSettings']) ? $addonConfig['sslSettings'] : [];

        $product    = Product::where('id', $params['packageid'])->first();
        $isWildcard = SslProductHelpers::isWildcardProduct($configProduct['product_id'], $product ? $product->name : '');

        $validation = strtoupper(trim((string)$configProduct['validation']));
        if(!in_array($validation, ['DV', 'OV', 'EV']))
        {
            $validation = 'DV';
        }

        $dcvMethods = array_values(array_filter(array_map('trim', explode(',', strtolower((string)$configProduct['dcv'])))));

        // Manual orders name the DNS record type (CNAME / TXT); AutoInstall creates the record the CA asks for, so it
        // keeps the single DNS method
        $manualMethods = array_values(array_intersect(['email', 'http', 'https', 'dns-cname', 'dns-txt'], $dcvMethods));
        if(!array_intersect(['dns-cname', 'dns-txt'], $manualMethods) && in_array('dns', $dcvMethods, true))
        {
            $manualMethods[] = 'dns';
        }
        // TheSSLStore: a product that offers both DNS record types (DigiCert brands) takes only TXT when it is ordered,
        // "dns-cname" is refused there ("order with dns-txt and change the validation method afterwards"). CNAME stays
        // available afterwards on Change Approval Method. GoGetSSL lists both types for every brand and is left as is.
        if(strtoupper((string)$configProduct['provider']) === 'TSS' && in_array('dns-txt', $manualMethods, true))
        {
            $manualMethods = array_values(array_diff($manualMethods, ['dns-cname']));
        }
        if(!empty($sslSettings['disableEmailValidation']))
        {
            $manualMethods = array_values(array_diff($manualMethods, ['email']));
        }
        if($isWildcard)
        {
            $manualMethods = array_values(array_diff($manualMethods, ['http', 'https']));
        }

        // Same methods as in SSLCENTERWHMCS: dns-cname / dns-txt from the API product are shown as one DNS method
        $dcvMethods = array_map(function($method) {
            return in_array($method, ['dns-cname', 'dns-txt']) ? 'dns' : $method;
        }, $dcvMethods);
        $dcvMethods = array_values(array_intersect(['email', 'http', 'https', 'dns'], $dcvMethods));
        if(empty($dcvMethods))
        {
            $dcvMethods = ['email', 'http', 'https', 'dns'];
        }
        if(!empty($sslSettings['disableEmailValidation']))
        {
            $dcvMethods = array_values(array_diff($dcvMethods, ['email']));
        }
        if($isWildcard)
        {
            $dcvMethods = array_values(array_diff($dcvMethods, ['http', 'https']));
        }

        $sansLimit         = (int)$params['configoption7'] + (isset($params['configoptions']['sans']) ? (int)$params['configoptions']['sans'] : 0);
        $wildcardSansLimit = (int)$params['configoption8'] + (isset($params['configoptions']['sans_wildcard']) ? (int)$params['configoptions']['sans_wildcard'] : 0);

        return [
            'dcvMethodsManual'   => $manualMethods ?: $dcvMethods,
            'productName'        => $product ? $product->name : 'SSL Certificate',
            'isWildcard'         => $isWildcard,
            'validation'         => $validation,
            'dcvMethods'         => $dcvMethods,
            'sansLimit'          => $sansLimit,
            'wildcardSansLimit'  => $wildcardSansLimit,
            'enableCsrGenerator' => !empty($sslSettings['enableCsrGenerator']),
            'useProfileForCsr'   => !empty($sslSettings['useProfileDetailsForCsr']),
            'defaultCsrCountry'  => isset($sslSettings['defaultCsrCountry']) ? (string)$sslSettings['defaultCsrCountry'] : '',
            'adminFormHidden'    => !empty($sslSettings['autoDetailsForDvOrders']) && $validation === 'DV',
            // SHA-256 / SHA-384 only for TheSSLStore DigiCert OV / EV (M-15); no choice for any other product
            'hashChoice'         => \TSSGGSModule\App\Libs\Certificates\SignatureHash::offered((string)$configProduct['provider'], (string)$configProduct['product_id']),
            // GW-010: base domain / exact name validation, TheSSLStore DigiCert products only
            'scopeChoice'        => \TSSGGSModule\App\Libs\Certificates\DcvScope::offered((string)$configProduct['provider'], (string)$configProduct['product_id']),
        ];
    }

    private function getCountriesList()
    {
        $file      = (defined('ROOTDIR') ? ROOTDIR : dirname(__DIR__, 6)) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'country' . DIRECTORY_SEPARATOR . 'dist.countries.json';
        $countries = [];
        if(file_exists($file))
        {
            $decoded = json_decode(file_get_contents($file), true);
            if(is_array($decoded))
            {
                foreach($decoded as $code => $country)
                {
                    $countries[$code] = isset($country['name']) ? $country['name'] : $code;
                }
            }
        }
        asort($countries);

        return $countries;
    }

    private function sslConfigurationHTML($input, $vars = [])
    {
        $params    = $input['params'];
        $serviceId = (int)$params['serviceid'];
        $userId    = (int)$params['userid'];
        $settings  = $this->getSslConfigurationSettings($params);

        // All client's cPanel accounts - null means manual enrollment only
        $cpanelDomains = null;
        try
        {
            // the lists come from a short-lived cache; "refresh the list" (refreshdomains=1) asks the servers live
            $cpanelDomains = Cpanel::getMergedDomainsGrouped($userId, !empty($_GET['refreshdomains']));
        }
        catch(\Throwable $e)
        {
        }

        // Each parent domain is an optgroup with itself + its subdomains
        $domainGroups = [];
        if($cpanelDomains !== null)
        {
            $parents = [];
            if(!empty($cpanelDomains['main']))
            {
                $parents[] = $cpanelDomains['main'];
            }
            foreach(array_merge($cpanelDomains['addon'], $cpanelDomains['parked']) as $d)
            {
                $parents[] = $d;
            }
            foreach($parents as $parent)
            {
                $group = ['label' => $parent, 'domains' => [$parent]];
                foreach($cpanelDomains['subdomain'] as $sub)
                {
                    if($sub['parent'] === $parent)
                    {
                        $group['domains'][] = $sub['domain'];
                    }
                }
                $domainGroups[] = $group;
            }
        }

        $countries      = $this->getCountriesList();
        $defaultCountry = $settings['defaultCsrCountry'];
        $client         = Client::where('id', $userId)->first();

        // no default country in the settings: the client's own country, not the first one of the list
        if((!$defaultCountry || !isset($countries[strtoupper((string)$defaultCountry)])) && $client && isset($countries[strtoupper((string)$client->country)]))
        {
            $defaultCountry = strtoupper((string)$client->country);
        }

        $csrDefaults = ['country' => $defaultCountry, 'state' => '', 'city' => '', 'org' => '', 'email' => ''];
        if($settings['useProfileForCsr'] && $client)
        {
            $clientCountry = strtoupper(trim((string)$client->country));
            if($clientCountry && isset($countries[$clientCountry]))
            {
                $csrDefaults['country'] = $clientCountry;
            }
            $csrDefaults['state'] = (string)$client->state;
            $csrDefaults['city']  = (string)$client->city;
            $csrDefaults['org']   = (string)$client->companyname;
            $csrDefaults['email'] = (string)$client->email;
        }

        $vars['allOk']              = true;
        $vars['serviceid']          = $serviceId;
        $vars['assetsURL']          = ClientArea::assetsUrl();
        $vars['productName']        = $settings['productName'];
        // a certificate for public IPs (CSR without common name): its names are entered as a list, no AutoInstall
        $vars['ipProduct']          = \TSSGGSModule\App\Libs\Certificates\IpCertificate::isProduct($params['packageid']);
        $vars['domainGroups']       = $vars['ipProduct'] ? [] : $domainGroups;
        $vars['hasCpanel']          = !$vars['ipProduct'] && !empty($domainGroups);
        $vars['dcvMethods']         = $settings['dcvMethods'];
        $vars['dcvMethodsManual']   = $settings['dcvMethodsManual'];
        $vars['countries']          = $countries;
        $vars['csrDefaults']        = $csrDefaults;
        $vars['client']             = $client;
        $vars['clientCountry']      = $client ? strtoupper((string)$client->country) : $defaultCountry;
        $vars['sansLimit']          = $settings['sansLimit'];
        $vars['wildcardSansLimit']  = $settings['wildcardSansLimit'];
        $vars['isMultiDomain']      = $settings['sansLimit'] > 0 || $settings['wildcardSansLimit'] > 0;
        $vars['isWildcard']         = $settings['isWildcard'];
        $vars['certTypeConfig']     = $settings['validation'] === 'DV' ? 'DV' : 'OV';
        $vars['enableCsrGenerator'] = $settings['enableCsrGenerator'];
        $vars['adminFormHidden']    = $settings['adminFormHidden'];
        $vars['hashChoice']         = $settings['hashChoice'];
        $vars['scopeChoice']        = $settings['scopeChoice'];
        $vars['productDomain']      = isset($params['domain']) ? $params['domain'] : '';
        // the free www name of the main domain (www.example.com / example.com), tested 2026-11-17: a product without
        // SAN support gets it from the vendor; a SAN-capable product does not - there the www names can be picked as
        // additional domains (App\Libs\Certificates\FreeName)
        $vars['wwwAlwaysFree']      = $this->productWithoutSans($params['packageid']);
        $vars['wwwInSanList']       = !$vars['wwwAlwaysFree'] && $settings['sansLimit'] > 0;
        if($vars['wwwInSanList'])
        {
            foreach($vars['domainGroups'] as $i => $group)
            {
                foreach($group['domains'] as $domain)
                {
                    if(stripos($domain, 'www.') !== 0 && !in_array('www.' . $domain, $group['domains'], true))
                    {
                        $vars['domainGroups'][$i]['www'][$domain] = 'www.' . $domain;
                    }
                }
            }
        }
        $vars['csrfToken']          = \generate_token('plain');
        $vars['agreement']          = CertificateService::agreement($params['packageid']);
        // OV / EV: the client's own organisations to pick from, or a new one (M-08)
        $vars['organizations']      = $settings['validation'] === 'DV' ? [] : array_map(function($organization) {
            return [
                'id'      => (int)$organization->id,
                'name'    => (string)$organization->name,
                'label'   => trim($organization->name . ($organization->city !== '' || $organization->country !== '' ? ' (' . trim($organization->city . ', ' . $organization->country, ', ') . ')' : '')),
            ];
        }, ClientOrganizations::forClient($userId));
        $vars['organizationsUrl']   = 'index.php?m=TSSGGSModule&page=organizations';

        // the order and billing card, and the line under the product name
        $service  = \WHMCS\Database\Capsule::table('tblhosting')->where('id', (int)$serviceId)->first();
        $currency = $service ? \getCurrency((int)$service->userid) : null;

        $vars['productGroup'] = $service ? (string)\WHMCS\Database\Capsule::table('tblproducts')
            ->join('tblproductgroups', 'tblproductgroups.id', '=', 'tblproducts.gid')
            ->where('tblproducts.id', (int)$service->packageid)->value('tblproductgroups.name') : '';
        $vars['serviceState'] = $service ? (string)$service->domainstatus : '';
        $vars['billing']      = $service ? [
            'registration'  => $this->smimeDate($service->regdate),
            'nextDue'       => $this->smimeDate($service->nextduedate),
            'amount'        => \formatCurrency($service->amount, $currency ? $currency['id'] : null),
            'cycle'         => (string)$service->billingcycle,
            'paymentMethod' => (string)(\WHMCS\Database\Capsule::table('tblpaymentgateways')
                ->where('gateway', $service->paymentmethod)->where('setting', 'name')->value('value') ?: $service->paymentmethod),
        ] : [];

        // a paid renewal waiting for these details: the client is told so, and until when the current certificate holds
        $renewalUntil          = \TSSGGSModule\App\Libs\Billing\RenewalPolicy::pendingRenewalUntil((int)$serviceId);
        $vars['renewalNotice'] = $renewalUntil !== '' ? sprintf(Text::get('sslRenewalPendingNotice'), $this->smimeDate($renewalUntil)) : '';

        return [
            'tpl'  => 'home_ssl_configuration',
            'vars' => $vars,
        ];
    }

    public function getApproverEmailsJSON($input, $vars = [])
    {
        $domain = isset($input['domain']) ? strtolower(trim($input['domain'])) : '';
        if(strpos($domain, '*.') === 0)
        {
            $domain = substr($domain, 2);
        }
        if(empty($domain))
        {
            return ['emails' => []];
        }

        try
        {
            $api    = $this->getSslApiForProduct($input['params']['packageid']);
            $result = $api->getDomainEmails([$domain]);
            $emails = [];
            foreach((array)$result as $row)
            {
                if(isset($row['emails']) && is_array($row['emails']))
                {
                    foreach($row['emails'] as $email)
                    {
                        if(is_string($email) && !empty($email))
                        {
                            $emails[] = $email;
                        }
                    }
                }
            }
            return ['emails' => array_values(array_unique($emails))];
        }
        catch(\Exception $e)
        {
            return ['emails' => []];
        }
    }

    private function parseSslDomainList($raw)
    {
        if(is_array($raw))
        {
            $raw = implode("\n", $raw);
        }
        $items = preg_split('/[\s,;]+/', trim((string)$raw));

        // Unicode names are ordered in their punycode form
        return array_values(array_unique(array_filter(array_map(function($item) {
            return strtolower(Domain::toAscii(trim($item)));
        }, $items))));
    }

    /** The gateway product has no SAN support (catalogue san missing or null): the vendor adds the free www name itself */
    private function productWithoutSans($packageId)
    {
        $config = (new ProductRepository())->forNewOrder((int)$packageId);
        $remote = RemoteProduct::where('remoteId', (string)($config['product_id'] ?? ''))->where('vendor', (string)($config['provider'] ?? ''))->first();
        $raw    = $remote ? $remote->rawData : null;
        $raw    = is_array($raw) ? $raw : (json_decode((string)$raw, true) ?: []);

        // the catalogue leaves san out (or null) for a product without SAN support
        return $remote !== null && ($raw['san'] ?? null) === null;
    }

    /** The gateway product accepts IP addresses as SANs (san.ip_allowed) */
    private function sanIpAllowed($packageId)
    {
        $config = (new ProductRepository())->forNewOrder((int)$packageId);
        $remote = RemoteProduct::where('remoteId', (string)($config['product_id'] ?? ''))->where('vendor', (string)($config['provider'] ?? ''))->first();
        $raw    = $remote ? $remote->rawData : [];
        $raw    = is_array($raw) ? $raw : (json_decode((string)$raw, true) ?: []);

        return !empty($raw['san']['ip_allowed']);
    }

    public function submitSslConfigurationJSON($input, $vars = [])
    {
        $this->requireCsrfToken();

        $serviceId = (int)$input['params']['serviceid'];
        if(!$this->acquireServiceLock($serviceId))
        {
            throw new \Exception(Text::get('sslConfigInProgress'));
        }

        try
        {
            return $this->doSubmitSslConfiguration($input);
        }
        finally
        {
            $this->releaseServiceLock($serviceId);
        }
    }

    private function doSubmitSslConfiguration($input)
    {
        $params    = $input['params'];
        $serviceId = (int)$params['serviceid'];
        $userId    = (int)$params['userid'];

        // a cancelled, suspended or fraud service must not order at the vendor
        if(($params['status'] ?? '') !== 'Active')
        {
            throw new \Exception(Text::get('smimeServiceNotActive'));
        }

        // a migrated order bought at payment: completed with its token (read once)
        \TSSGGSModule\App\Libs\Certificates\IncompleteOrder::claimMigrated($serviceId);
        $ssl = SSL::getByServiceId($serviceId);
        if(!$ssl || $ssl->status !== 'Awaiting Configuration' || !empty($ssl->remoteid))
        {
            throw new \Exception(Text::get('sslConfigAlreadySubmitted'));
        }

        if(CertificateService::agreement($params['packageid']) && empty($input['agreement']))
        {
            throw new \Exception(Text::get('serverCA', 'home', 'sslConfigAgreementRequired'));
        }

        $settings    = $this->getSslConfigurationSettings($params);
        $installType = (isset($input['install_type']) && $input['install_type'] === 'autoinstall') ? 'autoinstall' : 'manual';
        // a certificate for public IPs (CSR without common name, App\Libs\Certificates\IpCertificate): manual enrollment only
        $ipProduct = \TSSGGSModule\App\Libs\Certificates\IpCertificate::isProduct($params['packageid']);
        if($ipProduct)
        {
            $installType = 'manual';
        }
        $dcvMethod   = isset($input['dcv_method']) ? strtolower(trim($input['dcv_method'])) : '';
        $ownCsr      = ($installType === 'manual') ? trim(isset($input['own_csr']) ? $input['own_csr'] : '') : '';

        if(!in_array($dcvMethod, $installType === 'manual' ? $settings['dcvMethodsManual'] : $settings['dcvMethods'], true))
        {
            throw new \Exception(Text::get('sslConfigInvalidDcvMethod'));
        }
        if($installType === 'manual' && empty($ownCsr) && !$settings['enableCsrGenerator'])
        {
            throw new \Exception(Text::get('sslConfigOwnCsrRequired'));
        }

        // ---- Main domain ----
        $autoinstallDomain = '';
        if($ipProduct)
        {
            // every name is a SAN (public IP or domain); the CSR carries no common name
            if(!empty($ownCsr))
            {
                $csrSubject = @openssl_csr_get_subject($ownCsr);
                if($csrSubject === false)
                {
                    throw new \Exception(Text::get('csr_error'));
                }
                if(!empty($csrSubject['CN']))
                {
                    throw new \Exception(Text::get('sslConfigIpCsrHasCn'));
                }
                CertificateService::assertCsrKey($ownCsr);
            }
            $names = $this->parseSslDomainList(isset($input['san_domains']) ? $input['san_domains'] : '');
            if(!$names)
            {
                throw new \Exception(Text::get('sslConfigIpNamesRequired'));
            }
            // all names use a SAN of the product (there is no free common name)
            if(count($names) > max(1, (int)$settings['sansLimit']))
            {
                throw new \Exception(sprintf(Text::get('using_max_san'), max(1, (int)$settings['sansLimit'])));
            }
            $domainValidation = new Domain();
            foreach($names as $name)
            {
                $domainValidation->validateDomain($name, false, true);
            }
            $mainDomain   = $names[0];
            $isWildcardCn = false;
            $sanDomains   = array_slice($names, 1);
            $wildcardSans = [];
        }
        elseif($installType === 'autoinstall')
        {
            $mainDomain = isset($input['main_domain']) ? strtolower(trim($input['main_domain'])) : '';
            if(empty($mainDomain) || $mainDomain === '__manual__')
            {
                throw new \Exception(Text::get('sslConfigDomainRequired'));
            }
            $autoinstallDomain = strpos($mainDomain, '*.') === 0 ? substr($mainDomain, 2) : $mainDomain;
            if(Cpanel::getServiceByDomain($userId, $autoinstallDomain) === false)
            {
                throw new \Exception(sprintf(Text::get('sslConfigDomainNotInCpanel'), $autoinstallDomain));
            }
        }
        elseif(!empty($ownCsr))
        {
            $csrSubject = @openssl_csr_get_subject($ownCsr);
            if(!$csrSubject || empty($csrSubject['CN']))
            {
                throw new \Exception(Text::get('csr_error'));
            }
            CertificateService::assertCsrKey($ownCsr);
            $mainDomain = strtolower(trim($csrSubject['CN']));
        }
        else
        {
            $mainDomain = isset($input['manual_domain']) ? strtolower(Domain::toAscii($input['manual_domain'])) : '';
        }
        if(empty($mainDomain))
        {
            $mainDomain = strtolower(trim((string)$params['domain']));
        }
        if(empty($mainDomain))
        {
            throw new \Exception(Text::get('sslConfigDomainRequired'));
        }

        if(!$ipProduct)
        {
        $domainValidation = new Domain();
        $isWildcardCn     = strpos($mainDomain, '*.') === 0;
        $domainValidation->validateDomain($mainDomain, $isWildcardCn);

        // ---- SANs ----
        $sanDomains   = $this->parseSslDomainList(isset($input['san_domains']) ? $input['san_domains'] : '');
        $wildcardSans = [];
        foreach($this->parseSslDomainList(isset($input['wildcard_san']) ? $input['wildcard_san'] : '') as $wildcardSan)
        {
            $wildcardSans[] = strpos($wildcardSan, '*.') === 0 ? $wildcardSan : '*.' . $wildcardSan;
        }
        // SANs written into the client's own CSR are never used: CSR tools often add the free www. / bare twin of
        // the common name, which would take a paid SAN slot (or be refused by the certificate authority)
        // a SAN equal to the common name, or listed twice, would use a paid slot for nothing
        $sanDomains   = array_values(array_unique(array_diff($sanDomains, [$mainDomain])));
        $wildcardSans = array_values(array_unique(array_diff($wildcardSans, [$mainDomain])));

        if(count($sanDomains) > $settings['sansLimit'])
        {
            throw new \Exception(sprintf(Text::get('using_max_san'), $settings['sansLimit']));
        }
        if(count($wildcardSans) > $settings['wildcardSansLimit'])
        {
            throw new \Exception(sprintf(Text::get('using_max_san_wildcard'), $settings['wildcardSansLimit']));
        }
        $ipAllowed = $this->sanIpAllowed($params['packageid']);
        foreach($sanDomains as $sanDomain)
        {
            $domainValidation->validateDomain($sanDomain, false, $ipAllowed);
        }
        foreach($wildcardSans as $wildcardSan)
        {
            $domainValidation->validateDomain($wildcardSan, true);
        }
        }

        // ---- CSR ----
        $privateKey = '';
        if(!empty($ownCsr))
        {
            $csrCode = $ownCsr;
        }
        else
        {
            $commonName = $mainDomain;
            // both are marked required on the form; the CA refuses an OV / EV CSR without them
            if(trim((string)($input['csr_state'] ?? '')) === '' || trim((string)($input['csr_city'] ?? '')) === '')
            {
                throw new \Exception(Text::get('error_csr_state_city'));
            }

            $privKey = openssl_pkey_new([
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
            ]);
            if(!$privKey || !openssl_pkey_export($privKey, $privateKey))
            {
                throw new \Exception(Text::get('error_csr_generate'));
            }

            $dn  = array_filter([
                'countryName'            => strtoupper(!empty($input['csr_country']) ? $input['csr_country'] : 'US'),
                'stateOrProvinceName'    => isset($input['csr_state']) ? trim($input['csr_state']) : '',
                'localityName'           => isset($input['csr_city']) ? trim($input['csr_city']) : '',
                'organizationName'       => !empty($input['csr_org']) ? trim($input['csr_org']) : ($ipProduct ? '' : $commonName),
                'organizationalUnitName' => isset($input['csr_org_unit']) ? trim($input['csr_org_unit']) : '',
                // an IP certificate's CSR has no common name: its names are all SANs of the order
                'commonName'             => $ipProduct ? '' : $commonName,
                'emailAddress'           => isset($input['csr_email']) ? trim($input['csr_email']) : '',
            ], function($v) { return $v !== ''; });
            $csr = openssl_csr_new($dn, $privKey, ['digest_alg' => 'sha256']);
            if(!$csr || !openssl_csr_export($csr, $csrCode))
            {
                throw new \Exception(Text::get('error_csr_generate'));
            }
        }

        $csrSubject = openssl_csr_get_subject($csrCode);
        if($ipProduct)
        {
            // the main name of an IP certificate is the first name entered (not in the CSR)
            if($csrSubject === false)
            {
                throw new \Exception(Text::get('csr_error'));
            }
            $commonName = $mainDomain;
        }
        else
        {
            if(!$csrSubject || empty($csrSubject['CN']))
            {
                throw new \Exception(Text::get('csr_error'));
            }
            $commonName = $csrSubject['CN'];
        }

        // ---- Validation methods (format expected by SSLStepThree) ----
        $allDomains = array_values(array_unique(array_merge([$commonName], array_diff(array_merge($sanDomains, $wildcardSans), [$commonName]))));
        $method     = [];
        $approver   = [];

        if($dcvMethod === 'email')
        {
            $approverEmail = isset($input['approver_email']) ? trim($input['approver_email']) : '';
            if(empty($approverEmail))
            {
                throw new \Exception(Text::get('sslConfigApproverEmailRequired'));
            }

            $otherDomains = array_values(array_diff($allDomains, [$commonName]));
            $sanApprovers = !empty($otherDomains)
                ? AutoInstallHelpers::pickApproverEmails($this->getSslApiForProduct($params['packageid']), $otherDomains)
                : [];
        }

        \TSSGGSModule\App\Libs\Billing\SanUpgrade::assertWithinLimits($serviceId, $commonName, $allDomains, \TSSGGSModule\App\Libs\Billing\SanUpgrade::paidQuantities($params));
        // *. only on a wildcard product, or a FLEX product with the Wildcard choice paid
        \TSSGGSModule\App\Libs\Certificates\MainDomain::assertCommonName((int)$serviceId, (string)$commonName);

        foreach($allDomains as $domain)
        {
            $domainMethod = $dcvMethod;
            // File based validation is not possible for wildcard names
            if(strpos($domain, '*.') === 0 && in_array($domainMethod, ['http', 'https']))
            {
                $domainMethod = 'dns';
            }
            $method[$domain] = $domainMethod;

            if($domainMethod !== 'email')
            {
                continue;
            }
            if($domain === $commonName)
            {
                $approver[$domain] = $approverEmail;
                continue;
            }

            if(empty($sanApprovers[$domain]))
            {
                throw new \Exception(sprintf(Text::get('sslConfigNoApproverForDomain'), $domain));
            }
            $approver[$domain] = $sanApprovers[$domain];
        }

        // ---- Contacts ----
        $client = Client::where('id', $userId)->first();
        if($settings['adminFormHidden'] && $client)
        {
            $contact = [
                'firstname'   => $client->firstname,
                'lastname'    => $client->lastname,
                'jobtitle'    => 'IT',
                'email'       => $client->email,
                'phonenumber' => $client->phonenumber,
                'address1'    => $client->address1,
                'city'        => $client->city,
                'state'       => $client->state,
                'postcode'    => $client->postcode,
                'country'     => $client->country,
                'organization_name' => (string)$client->companyname,
            ];
        }
        else
        {
            $contact = [
                'firstname'   => isset($input['admin_firstname']) ? trim($input['admin_firstname']) : '',
                'lastname'    => isset($input['admin_lastname']) ? trim($input['admin_lastname']) : '',
                'jobtitle'    => isset($input['admin_title']) ? trim($input['admin_title']) : '',
                'email'       => isset($input['admin_email']) ? trim($input['admin_email']) : '',
                'phonenumber' => isset($input['admin_phone']) ? trim($input['admin_phone']) : '',
                'address1'    => isset($input['admin_addressline1']) ? trim($input['admin_addressline1']) : '',
                'city'        => isset($input['admin_city']) ? trim($input['admin_city']) : '',
                'state'       => isset($input['admin_region']) ? trim($input['admin_region']) : '',
                'postcode'    => isset($input['admin_postalcode']) ? trim($input['admin_postalcode']) : '',
                'country'     => isset($input['admin_country']) ? strtoupper(trim($input['admin_country'])) : '',
            ];
            foreach(['firstname', 'lastname', 'email', 'phonenumber'] as $requiredField)
            {
                if(empty($contact[$requiredField]))
                {
                    throw new \Exception(Text::get('sslConfigContactRequired'));
                }
            }
        }

        // ---- Organisation of an OV / EV order: one of the client's list, or a new one added to it (M-08) ----
        $organizationPayload = null;
        if($settings['validation'] !== 'DV')
        {
            $organizationPayload = $this->organizationForOrder($input, $userId, $params['packageid'], $settings['validation'], $contact);
            $contact['organization_name'] = (string)($organizationPayload['name'] ?? '');
        }

        // ---- Place the order (same path as WHMCS configuressl.php step three) ----
        $stepParams = array_merge($params, $contact, [
            'organization_payload' => $organizationPayload,
            'csr'         => $csrCode,
            'method'      => $method,
            'approver'    => $approver,
            // the order's main name when it is not the CSR's common name (IP certificates)
            'common_name' => $ipProduct ? $commonName : '',
            // SHA-384 chosen on a TheSSLStore DigiCert OV / EV product (M-15); otherwise the vendor default
            'signature_hash' => \TSSGGSModule\App\Libs\Certificates\SignatureHash::forOrder($settings['hashChoice'], $input['signature_hash'] ?? '', (string)$csrCode),
            // GW-010: only a chosen scope is sent; none = DigiCert's account default
            'dcv_scope'      => \TSSGGSModule\App\Libs\Certificates\DcvScope::forOrder($settings['scopeChoice'], $input['dcv_scope'] ?? ''),
        ]);
        $result = (new SSLStepThree())->run($stepParams);

        $ssl = SSL::getByServiceId($serviceId);
        // the token completed the order elsewhere meanwhile: the service follows that order, these details are not used
        if(empty($ssl->remoteid) || (is_array($result) && !empty($result['adopted'])))
        {
            throw new \Exception(\TSSGGSModule\App\Libs\Support\VendorError::forClient(is_array($result) && !empty($result['error']) ? (string)$result['error'] : Text::get('sslConfigOrderFailed'), $serviceId, $userId));
        }

        Capsule::table('tblsslorders')->where('serviceid', $serviceId)->update([
            'status'         => 'Configuration Submitted',
            'completiondate' => date('Y-m-d H:i:s'),
        ]);

        if($installType === 'autoinstall')
        {
            $isWildcardOrder  = $isWildcardCn || !empty($wildcardSans);
            $dnsFallbackEmail = ($dcvMethod === 'dns' && !empty($input['dns_fallback_email'])) ? trim($input['dns_fallback_email']) : '';

            $validateTaskData = [
                'domain'       => $autoinstallDomain,
                'api_order_id' => (int)$ssl->remoteid,
                'is_wildcard'  => $isWildcardOrder,
            ];
            if($dcvMethod === 'dns')
            {
                $validateTaskData['dns_check_start'] = time();
            }
            if($dnsFallbackEmail)
            {
                $validateTaskData['dns_fallback_email'] = $dnsFallbackEmail;
            }

            AutoInstallHelpers::onConfigured($serviceId, $userId, [
                'install_type'       => 'autoinstall',
                'domain'             => $autoinstallDomain,
                'common_name'        => $commonName,
                'dcv_method'         => $dcvMethod,
                'dns_fallback_email' => $dnsFallbackEmail,
                'is_wildcard'        => $isWildcardOrder,
                'private_key'        => \encrypt($privateKey),
                'created_at'         => date('Y-m-d H:i:s'),
            ], $validateTaskData);
        }

        // keep the key the module generated (here or in the CSR generator) for "Install on server"
        try
        {
            if(!empty($privateKey))
            {
                CertificateService::storePrivateKey($serviceId, $privateKey);
            }
            elseif(!empty($ownCsr))
            {
                CertificateService::rememberGeneratedKey($serviceId, $ownCsr);
            }
        }
        catch(\Throwable $e)
        {
        }

        $response = [
            'success'        => true,
            'install_type'   => $installType,
            'approver_email' => isset($approver[$commonName]) ? $approver[$commonName] : '',
        ];

        // Manual enrollment with a generated CSR - the client has to take the private key now
        if($installType === 'manual' && !empty($privateKey))
        {
            $response['private_key']     = $privateKey;
            $response['private_key_handle'] = \TSSGGSModule\App\Libs\Certificates\PrivateKeyDownload::store((int)$serviceId, $privateKey);
        }

        return $response;
    }

    /**
     * contacts.organization of the order (M-08): the organisation the client picked from their own list (any other ID
     * is refused), or the new one entered on the form - saved to the list first, so it is there for the next order
     * even when this one fails. TheSSLStore DigiCert products get the DigiCert organisation's ID.
     */
    private function organizationForOrder(array $input, int $userId, $packageId, string $validation, array $contact): array
    {
        $choice        = isset($input['org_choice']) ? (string)$input['org_choice'] : 'new';
        try
        {
            if($choice !== 'new')
            {
                $organization = ClientOrganizations::find($userId, (int)$choice);
                if(!$organization)
                {
                    throw new \InvalidArgumentException(\TSSGGSModule\App\Libs\Support\ClientText::get('orgNotFound', 'The organization was not found.'));
                }
            }
            else
            {
                $fields = [];
                foreach(ClientOrganizations::FIELDS as $field)
                {
                    $fields[$field] = isset($input['org_' . $field]) ? (string)$input['org_' . $field] : '';
                }
                $organization = ClientOrganizations::save($userId, $fields, $this->organizationContact($contact));
            }

            $configProduct = (new ProductRepository())->forNewOrder($packageId);
            $payload       = ClientOrganizations::forOrder($organization, (string)$configProduct['provider'], (string)$configProduct['product_id'], $validation, $this->organizationContact($contact));
        }
        catch(\InvalidArgumentException $e)
        {
            throw new \Exception($e->getMessage());
        }

        return $payload + ['name' => (string)$organization->name];
    }

    /** the order's administrator as the organisation's contact at DigiCert */
    private function organizationContact(array $contact): array
    {
        return [
            'first_name' => (string)($contact['firstname'] ?? ''),
            'last_name'  => (string)($contact['lastname'] ?? ''),
            'email'      => (string)($contact['email'] ?? ''),
            'title'      => (string)($contact['jobtitle'] ?? ''),
            'phone'      => (string)($contact['phonenumber'] ?? ''),
        ];
    }
}
