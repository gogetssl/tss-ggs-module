<?php

namespace TSSGGSModule\App\Libs\Emails;

use TSSGGSModule\App\Helpers\AutoInstallEmailTemplates;
use TSSGGSModule\App\Helpers\EmailTemplates;
use TSSGGSModule\App\Libs\Support\Edition;

/**
 * The client e-mails the module sends: key (WHMCS template name suffix), group, merge fields the code passes,
 * default subject and text. Titles and "when sent" texts are in the language file (admin.emails.name_<slug>, when_<slug>).
 */
class EmailCatalog
{
    const GROUPS = ['order', 'validation', 'issued', 'renewals', 'problems'];

    /** key => [group, extra merge fields, sent by this version] */
    const META = [
        'Configuration Required'            => ['order', ['ssl_configuration_link'], true],
        'S/MIME Configuration Required'     => ['order', ['ssl_configuration_link'], true],
        'Code Signing Configuration Required' => ['order', ['ssl_configuration_link'], true],
        'ACME Subscription Configuration'   => ['order', ['ssl_configuration_link'], true],
        'Document Signing Configuration Required' => ['order', ['ssl_configuration_link'], true],
        'CodeGuard Licence Ready'           => ['order', ['ssl_configuration_link'], true],
        'HackerGuardian PCI Configuration Required' => ['order', ['ssl_configuration_link'], true],
        'LEI Configuration Required'        => ['order', ['ssl_configuration_link'], true],
        'Mark Certificate Enrolment'        => ['order', ['mc_enrollment_link'], true],
        'DNS Validation Switched to Email'  => ['validation', ['domain', 'dcv_email', 'order_url'], true],
        'S/MIME Mailbox Not Confirmed'      => ['validation', ['smime_pending_emails', 'smime_ordered_date', 'order_url'], true],
        'Validation Warning'                => ['validation', ['domain', 'dcv_method', 'order_url'], true],
        'Organization Validation Required'  => ['validation', ['validation_type', 'is_renewal', 'order_url'], true],
        'Send Certificate'                  => ['issued', ['domain', 'ssl_certyficate', 'crt_code'], true],
        'Certificate Installed'             => ['issued', ['domain', 'order_url'], true],
        'S/MIME Certificate Issued'         => ['issued', ['smime_emails', 'smime_valid_till', 'smime_csr_provided', 'order_url'], true],
        'Code Signing Certificate Issued'   => ['issued', ['cs_organization', 'cs_valid_till', 'cs_method', 'cs_tracking_url', 'cs_token_setup_url', 'order_url'], true],
        'Document Signing Certificate Issued' => ['issued', ['ds_organization', 'ds_valid_till', 'ds_method', 'ds_tracking_url', 'order_url'], true],
        'HackerGuardian PCI Scan Account Ready' => ['issued', ['pci_organization', 'pci_username', 'pci_login_url', 'order_url'], true],
        'LEI Issued'                        => ['issued', ['lei_number', 'lei_legal_name', 'lei_valid_till', 'lei_is_renewal', 'order_url'], true],
        'Service Expiration'                => ['renewals', ['expireDaysLeft'], true],
        'S/MIME Expiration'                 => ['renewals', ['expireDaysLeft'], true],
        'Code Signing Expiration'           => ['renewals', ['expireDaysLeft'], true],
        'Reissue'                           => ['renewals', [], true],
        'Renewal Started'                   => ['renewals', ['domain', 'cert_expiry', 'days_left', 'order_url'], true],
        'Renewal Invoice Created'           => ['renewals', ['invoice_id', 'invoice_total', 'invoice_due_date', 'invoice_url'], true],
        'Product Discontinued'              => ['renewals', [], true],
        'Renewal Complete'                  => ['renewals', ['domain', 'order_url'], true],
        'Certificate Autorenewed'           => ['renewals', ['domain', 'order_number', 'common_name', 'order_url'], true],
        'Renewal Details Required'          => ['renewals', ['ssl_configuration_link'], true],
        'ACME Subscription Expiration'      => ['renewals', [], true],
        'ACME Subscription Renewal'         => ['renewals', [], true],
        'Auto Reissue Failed'               => ['problems', ['domain', 'cert_expiry', 'days_left', 'error_message', 'order_url'], true],
        'Certificate Revoked'               => ['problems', ['domain', 'serial_number', 'support_url', 'order_url'], true],
        'Certificate Expired'               => ['problems', ['domain', 'cert_expiry'], true],
    ];

    /**
     * Merge fields WHMCS fills for every service e-mail (shown in the editor next to the template's own fields)
     */
    const STANDARD_FIELDS = ['client_name', 'client_first_name', 'client_last_name', 'client_email', 'service_product_name', 'service_domain', 'service_id', 'domain', 'order_url', 'storeorder_id', 'product_name', 'cert_expiry_date', 'subscription_end_date', 'expireDaysLeft', 'signature', 'company_name', 'whmcs_url'];

    protected static $all;

    /**
     * @return array key => ['key', 'slug', 'group', 'fields', 'sent', 'subject', 'message']
     */
    public static function all()
    {
        if(self::$all !== null)
        {
            return self::$all;
        }

        $defaults = [];
        foreach(EmailTemplates::TEMPLATE_NAMES as $name)
        {
            $defaults[constant(EmailTemplates::class . '::' . $name . '_TEMPLATE')] = EmailTemplates::defaults($name);
        }
        foreach(AutoInstallEmailTemplates::definitions() as $key => $definition)
        {
            $defaults[$key] = $definition;
        }

        self::$all = [];
        foreach(self::META as $key => list($group, $fields, $sent))
        {
            if(!isset($defaults[$key]))
            {
                continue;
            }
            // code signing is sold through GoGetSSL only
            if(in_array($key, EmailTemplates::CS_TEMPLATES, true) && !in_array('ggs', Edition::vendors(), true))
            {
                continue;
            }
            // LEI codes are sold through GoGetSSL only (for now): the GoGetSSL Module, or TheSSLStore Plugin with GoGetSSL connected
            if(in_array($key, [EmailTemplates::LEI_CONFIGURATION_TEMPLATE, EmailTemplates::LEI_ISSUED_TEMPLATE], true) && !in_array('ggs', Edition::vendors(), true))
            {
                continue;
            }
            // document signing, CodeGuard, HackerGuardian PCI and mark certificates are sold through TheSSLStore only; a connected TheSSLStore
            // offers CodeGuard but not document signing or PCI (App\Libs\Gateway\CrossVendor)
            if(in_array($key, [EmailTemplates::DS_CONFIGURATION_TEMPLATE, EmailTemplates::DS_ISSUED_TEMPLATE,
                    EmailTemplates::PCI_CONFIGURATION_TEMPLATE, EmailTemplates::PCI_READY_TEMPLATE], true) && Edition::primaryVendor() !== Edition::TSS)
            {
                continue;
            }
            // CodeGuard and mark certificates: also with TheSSLStore connected to the GoGetSSL Module
            if(in_array($key, [EmailTemplates::CODE_GUARD_READY_TEMPLATE, EmailTemplates::MC_ENROLLMENT_TEMPLATE], true) && !in_array('tss', Edition::vendors(), true))
            {
                continue;
            }
            self::$all[$key] = [
                'key'     => $key,
                'slug'    => self::slug($key),
                'group'   => $group,
                'fields'  => $fields,
                'sent'    => $sent,
                'subject' => $defaults[$key][0],
                'message' => $defaults[$key][1],
            ];
        }

        return self::$all;
    }

    public static function slug($key)
    {
        return trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', $key)), '_');
    }

    public static function find($key)
    {
        $all = self::all();

        return isset($all[$key]) ? $all[$key] : null;
    }

    /**
     * Sample values for the extra merge fields (preview, test e-mail)
     */
    public static function sample($key, $serviceId)
    {
        $systemUrl = rtrim((string)\WHMCS\Database\Capsule::table('tblconfiguration')->where('setting', 'SystemURL')->value('value'), '/');
        $orderUrl  = $systemUrl . '/clientarea.php?action=productdetails&id=' . (int)$serviceId;

        return [
            'domain'                 => 'example.com',
            'common_name'            => 'www.example.com',
            'order_url'              => $orderUrl,
            'order_number'           => '123456',
            'cert_expiry'            => date('Y-m-d', strtotime('+20 days')),
            'days_left'              => 20,
            'expireDaysLeft'         => 15,
            'storeorder_id'          => '123456',
            'product_name'           => 'Example SSL certificate',
            'cert_expiry_date'       => date('Y-m-d', strtotime('+20 days')),
            'subscription_end_date'  => date('Y-m-d', strtotime('+20 days')),
            'error_message'          => 'The CA rejected the request (sample error)',
            'invoice_id'             => '1001',
            'invoice_total'          => '$99.00 USD',
            'invoice_due_date'       => date('Y-m-d', strtotime('+14 days')),
            'invoice_url'            => $systemUrl . '/viewinvoice.php?id=1001',
            'dcv_email'              => 'admin@example.com',
            'dcv_method'             => 'HTTP',
            'serial_number'          => '0A1B2C3D4E5F60718293A4B5C6D7E8F9',
            'support_url'            => $systemUrl . '/submitticket.php',
            'ds_organization'        => 'Example Ltd',
            'ds_valid_till'          => date('Y-m-d', strtotime('+1 year')),
            'ds_method'              => 'ship-token',
            'pci_organization'       => 'Example Ltd',
            'pci_username'           => 'exampl3ab',
            'pci_login_url'          => \TSSGGSModule\App\Libs\ProductLines\PciService::LOGIN_URL,
            'mc_enrollment_link'     => 'https://certificategeneration.com/en/certificate/process/0123456789abcdef',
            'lei_number'             => '529900T8BM49AURSDO55',
            'lei_legal_name'         => 'Example SIA',
            'lei_valid_till'         => date('Y-m-d', strtotime('+1 year')),
            'lei_is_renewal'         => 0,
            'validation_type'        => 'OV',
            'is_renewal'             => 0,
            'ssl_configuration_link' => $orderUrl . '&configssl=1',
            'ssl_certyficate'        => '-----BEGIN CERTIFICATE-----<br>(CA bundle)<br>-----END CERTIFICATE-----',
            'crt_code'               => '-----BEGIN CERTIFICATE-----<br>(certificate)<br>-----END CERTIFICATE-----',
        ];
    }
}
