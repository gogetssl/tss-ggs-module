<?php

namespace TSSGGSModule\App\ClientArea;

use TSSGGSModule\Server\Text;
use TSSGGSModule\App\Libs\Certificates\ClientSslSummary;
use TSSGGSModule\App\Libs\Support\GeneralSettings;
use TSSGGSModule\App\Libs\Support\ClientText;
use TSSGGSModule\App\Libs\Certificates\ClientOrganizations;

/**
 * Client area pages of the addon (index.php?m=TSSGGSModule): the client's SSL certificates filtered like the
 * summary panel, and "SSL Certificates by Domain". Plain Smarty templates in templates/clientarea/.
 */
class SslPages
{
    const MODULE_URL = 'index.php?m=TSSGGSModule';

    public static function render(array $request)
    {
        self::bootLang();

        if(isset($request['page']) && $request['page'] === 'tools' && GeneralSettings::enabled('sslTools'))
        {
            return self::tools();
        }
        if(isset($request['page']) && $request['page'] === 'organizations')
        {
            return self::organizations($request);
        }

        $userId  = isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : 0;
        $summary = new ClientSslSummary($userId);
        $page    = isset($request['page']) && $request['page'] === 'domains' && GeneralSettings::enabled('certificatesByDomain') ? 'domains' : 'certificates';

        $vars = [
            'moduleUrl' => self::MODULE_URL,
            'counts'    => $summary->counts(),
            'page'      => $page,
            'byDomain'  => GeneralSettings::enabled('certificatesByDomain'),
            't'         => self::texts(),
        ];

        if($page === 'domains')
        {
            $search = isset($request['search']) ? strtolower(trim((string)$request['search'])) : '';
            $status = isset($request['status']) ? (string)$request['status'] : '';
            $rows   = [];
            foreach($summary->domains() as $domain => $certificates)
            {
                if($search !== '' && strpos($domain, $search) === false)
                {
                    continue;
                }
                $current = $certificates[0];
                if($status === 'active' && $current['status'] !== 'active' || $status === 'inactive' && $current['status'] === 'active')
                {
                    continue;
                }
                $rows[] = ['domain' => $domain, 'current' => $current, 'history' => array_slice($certificates, 1)];
            }

            $vars['domains'] = $rows;
            $vars['search']  = $search;
            $vars['status']  = $status;
            $title           = $vars['t']['domainsTitle'];
        }
        else
        {
            $type             = isset($request['type']) && in_array($request['type'], ClientSslSummary::TYPES, true) ? $request['type'] : 'total';
            $vars['type']     = $type;
            $vars['services'] = $summary->filter($type);
            $title            = $vars['t']['certificatesTitle'];
        }

        return [
            'pagetitle'    => $title,
            'breadcrumb'   => [self::MODULE_URL => $title],
            'templatefile' => 'templates/clientarea/' . ($page === 'domains' ? 'domains' : 'certificates'),
            'requirelogin' => true,
            'forcessl'     => false,
            'vars'         => $vars,
        ];
    }

    /**
     * "SSL Tools": CSR / certificate decoder, key match, converter, CSR generator, SSL checker (see SslTools). Every
     * action is a POST with the WHMCS token; a conversion answers with the file.
     */
    protected static function tools()
    {
        $vars = [
            'moduleUrl' => self::MODULE_URL,
            'token'     => function_exists('generate_token') ? \generate_token('plain') : '',
            'form'      => ['action' => '', 'host' => '', 'port' => 443, 'bits' => 2048],
            'result'    => null,
            'error'     => '',
            'active'    => '',
            't'         => self::toolTexts(),
        ];

        // the tools work for a signed-in client only: a visitor must not make the server generate keys or open connections
        if($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['uid']))
        {
            $action           = isset($_POST['action']) ? (string)$_POST['action'] : '';
            $vars['active']   = $action;
            $vars['form']     = array_merge($vars['form'], array_map('strval', array_filter($_POST, 'is_scalar')));
            try
            {
                if(!\TSSGGSModule\App\Libs\Support\CsrfToken::valid(isset($_POST['token']) ? $_POST['token'] : ''))
                {
                    throw new \Exception(\TSSGGSModule\App\Libs\Support\ClientText::get('toolsPageExpired', 'The page expired - reload it and try again.'));
                }
                $tools = '\TSSGGSModule\App\Libs\Certificates\SslTools';
                switch($action)
                {
                    case 'decodeCsr':
                        $vars['result'] = $tools::decodeCsr(isset($_POST['csr']) ? $_POST['csr'] : '');
                        break;
                    case 'decodeCert':
                        $vars['result'] = $tools::decodeCertificate(isset($_POST['certificate']) ? $_POST['certificate'] : '');
                        break;
                    case 'match':
                        $vars['result'] = $tools::matchKeys(isset($_POST['certificate']) ? $_POST['certificate'] : '', isset($_POST['csr']) ? $_POST['csr'] : '', isset($_POST['key']) ? $_POST['key'] : '');
                        break;
                    case 'generate':
                        $vars['result'] = $tools::generate([
                            'commonName' => isset($_POST['commonName']) ? $_POST['commonName'] : '', 'organization' => isset($_POST['organization']) ? $_POST['organization'] : '',
                            'unit' => isset($_POST['unit']) ? $_POST['unit'] : '', 'city' => isset($_POST['city']) ? $_POST['city'] : '', 'state' => isset($_POST['state']) ? $_POST['state'] : '',
                            'country' => isset($_POST['country']) ? $_POST['country'] : '', 'email' => isset($_POST['email']) ? $_POST['email'] : '',
                        ], isset($_POST['bits']) ? $_POST['bits'] : 2048);
                        break;
                    case 'check':
                        $vars['result'] = $tools::check(isset($_POST['host']) ? $_POST['host'] : '', isset($_POST['port']) ? $_POST['port'] : 443);
                        break;
                    case 'convert':
                        $mode = isset($_POST['mode']) ? (string)$_POST['mode'] : '';
                        $file = isset($_FILES['file']) && is_uploaded_file($_FILES['file']['tmp_name']) && $_FILES['file']['size'] < 1048576 ? file_get_contents($_FILES['file']['tmp_name']) : '';
                        $certificate = in_array($mode, ['der2pem', 'pfx2pem'], true) ? $file : (isset($_POST['certificate']) ? $_POST['certificate'] : '');
                        $converted   = $tools::convert($mode, $certificate, isset($_POST['key']) ? $_POST['key'] : '', isset($_POST['password']) ? $_POST['password'] : '', isset($_POST['chain']) ? $_POST['chain'] : '');
                        header('Content-Type: ' . $converted['mime']);
                        header('Content-Disposition: attachment; filename="' . $converted['filename'] . '"');
                        header('X-Content-Type-Options: nosniff');
                        echo $converted['content'];
                        exit;
                    default:
                        throw new \Exception(\TSSGGSModule\App\Libs\Support\ClientText::get('toolsChooseTool', 'Choose a tool.'));
                }
            }
            catch(\Exception $e)
            {
                $vars['error'] = $e->getMessage();
            }
            // the private key / password fields are never sent back to the page
            unset($vars['form']['key'], $vars['form']['password'], $vars['form']['token']);
        }

        return [
            'pagetitle'    => html_entity_decode($vars['t']['title'], ENT_QUOTES, 'UTF-8'),
            'breadcrumb'   => [self::MODULE_URL . '&page=tools' => html_entity_decode($vars['t']['title'], ENT_QUOTES, 'UTF-8')],
            'templatefile' => 'templates/clientarea/tools',
            'requirelogin' => true,
            'forcessl'     => false,
            'vars'         => $vars,
        ];
    }

    /**
     * "My organizations" (M-08): the OV / EV organisations of the signed-in client - only their own, every change
     * checks the owner (ClientOrganizations). Add, change (until the organisation is at the certificate authority),
     * remove from the list; the validation status of a TheSSLStore DigiCert organisation is read from the gateway.
     */
    protected static function organizations(array $request)
    {
        $userId = isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : 0;
        $vars   = [
            'moduleUrl' => self::MODULE_URL,
            'token'     => function_exists('generate_token') ? \generate_token('plain') : '',
            't'         => self::organizationTexts(),
            'error'     => '',
            'success'   => '',
            'form'      => null,
            'countries' => self::countries(),
        ];

        $editId = isset($request['edit']) ? (int)$request['edit'] : 0;
        if($_SERVER['REQUEST_METHOD'] === 'POST' && $userId > 0)
        {
            $action = isset($_POST['action']) ? (string)$_POST['action'] : '';
            $id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            try
            {
                if(!\TSSGGSModule\App\Libs\Support\CsrfToken::valid(isset($_POST['token']) ? $_POST['token'] : ''))
                {
                    throw new \InvalidArgumentException(ClientText::get('toolsPageExpired', 'The page expired - reload it and try again.'));
                }
                if($action === 'delete')
                {
                    if(!ClientOrganizations::delete($userId, $id))
                    {
                        throw new \InvalidArgumentException(ClientText::get('orgNotFound', 'The organization was not found.'));
                    }
                    $vars['success'] = $vars['t']['removed'];
                }
                elseif($action === 'save')
                {
                    ClientOrganizations::save($userId, self::postedGroup('org_', ClientOrganizations::FIELDS), self::postedGroup('contact_', ClientOrganizations::CONTACT_FIELDS), $id);
                    $vars['success'] = $vars['t']['saved'];
                    $editId          = 0;
                }
            }
            catch(\InvalidArgumentException $e)
            {
                $vars['error'] = $e->getMessage();
                // the form stays filled in
                if($action === 'save')
                {
                    $vars['form'] = ['id' => $id] + self::postedGroup('org_', ClientOrganizations::FIELDS) + ['contact' => self::postedGroup('contact_', ClientOrganizations::CONTACT_FIELDS)];
                }
            }
        }

        $rows = [];
        foreach(ClientOrganizations::forClient($userId) as $organization)
        {
            $organization = ClientOrganizations::refresh($organization);
            $rows[]       = [
                'id'          => (int)$organization->id,
                'name'        => (string)$organization->name,
                'assumedName' => (string)$organization->assumed_name,
                'address'     => implode(', ', array_filter([(string)$organization->address_line_1, (string)$organization->address_line_2, (string)$organization->city, (string)$organization->region, (string)$organization->postal_code, (string)$organization->country], 'strlen')),
                'phone'       => (string)$organization->phone,
                'submitted'   => (int)$organization->remote_id > 0,
                'status'      => strtolower((string)$organization->status),
                'validations' => ClientOrganizations::validationSummary((array)$organization->validations),
            ];
            if($editId === (int)$organization->id && $vars['form'] === null && (int)$organization->remote_id === 0)
            {
                $vars['form'] = ['id' => (int)$organization->id] + ClientOrganizations::clean($organization->toArray()) + ['contact' => ClientOrganizations::cleanContact((array)$organization->contact)];
            }
        }
        $vars['organizations'] = $rows;
        $vars['showForm']      = $vars['form'] !== null || isset($request['add']) || !$rows;
        if($vars['form'] === null)
        {
            $vars['form'] = self::emptyOrganizationForm($userId);
        }

        $title = html_entity_decode($vars['t']['title'], ENT_QUOTES, 'UTF-8');

        return [
            'pagetitle'    => $title,
            'breadcrumb'   => [self::MODULE_URL . '&page=organizations' => $title],
            'templatefile' => 'templates/clientarea/organizations',
            'requirelogin' => true,
            'forcessl'     => false,
            'vars'         => $vars,
        ];
    }

    /** a new organisation's form, filled in from the client's profile */
    protected static function emptyOrganizationForm(int $userId): array
    {
        $client = $userId > 0 ? \WHMCS\Database\Capsule::table('tblclients')->where('id', $userId)->first() : null;
        $value  = function($field) use ($client) {
            return $client ? trim((string)$client->{$field}) : '';
        };

        return [
            'id'             => 0,
            'name'           => $value('companyname'),
            'assumed_name'   => '',
            'division'       => '',
            'duns'           => '',
            'address_line_1' => $value('address1'),
            'address_line_2' => $value('address2'),
            'city'           => $value('city'),
            'region'         => $value('state'),
            'postal_code'    => $value('postcode'),
            'country'        => strtoupper($value('country')),
            'phone'          => $value('phonenumber'),
            'contact'        => [
                'first_name' => $value('firstname'),
                'last_name'  => $value('lastname'),
                'email'      => $value('email'),
                'title'      => '',
                'phone'      => $value('phonenumber'),
            ],
        ];
    }

    /** posted fields with a prefix: org_name => name */
    protected static function postedGroup(string $prefix, array $fields): array
    {
        $values = [];
        foreach($fields as $field)
        {
            $values[$field] = isset($_POST[$prefix . $field]) && is_scalar($_POST[$prefix . $field]) ? trim((string)$_POST[$prefix . $field]) : '';
        }

        return $values;
    }

    /** code => name, from WHMCS's country list */
    protected static function countries(): array
    {
        $file      = (defined('ROOTDIR') ? ROOTDIR : dirname(__DIR__, 5)) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'country' . DIRECTORY_SEPARATOR . 'dist.countries.json';
        $countries = [];
        $decoded   = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        foreach(is_array($decoded) ? $decoded : [] as $code => $country)
        {
            $countries[$code] = isset($country['name']) ? (string)$country['name'] : (string)$code;
        }
        asort($countries);

        return $countries;
    }

    const ORGANIZATION_TEXTS = ['title', 'intro', 'add', 'edit', 'save', 'cancel', 'remove', 'removeConfirm', 'removed', 'saved', 'none',
                                'name', 'assumedName', 'division', 'duns', 'address1', 'address2', 'city', 'region', 'postalCode', 'country',
                                'phone', 'contact', 'contactIntro', 'firstName', 'lastName', 'email', 'jobTitle', 'address', 'status',
                                'notSubmitted', 'submittedLocked', 'status_pending', 'status_validated', 'status_active', 'status_expired',
                                'status_rejected', 'status_inactive', 'myOrganizations'];

    /** Texts of "My organizations" ($_LANG['organizations'] of the server module language files) */
    public static function organizationTexts()
    {
        self::bootLang();

        $texts = [];
        foreach(self::ORGANIZATION_TEXTS as $key)
        {
            $texts[$key] = Text::get('organizations', $key);
        }

        return $texts;
    }

    /**
     * Texts of the client pages from the server module language files (incl. langs/overrides)
     */
    public static function texts()
    {
        self::bootLang();

        $keys  = ['certificatesTitle', 'domainsTitle', 'summaryTitle', 'viewAll', 'total', 'unpaid', 'awaiting', 'processing', 'expires_soon',
                  'domain', 'product', 'status', 'validTill', 'nextDueDate', 'manage', 'payInvoice', 'noCertificates', 'search',
                  'searchPlaceholder', 'allStatuses', 'activeOnly', 'inactiveOnly', 'history', 'ordered', 'validFrom', 'noDomains',
                  'byDomain', 'listView', 'certificate', 'status_active', 'status_processing', 'status_pending', 'status_cancelled',
                  'status_expired', 'status_rejected', 'status_revoked', 'status_awaiting', 'status_terminated', 'sslTools'];
        $texts = [];
        foreach($keys as $key)
        {
            $texts[$key] = Text::get('clientPages', $key);
        }

        return $texts;
    }

    /**
     * Texts of the SSL Tools page ($_LANG['sslTools'] of the server module language files, incl. langs/overrides),
     * HTML-encoded like every other Lang text
     */
    public static function toolTexts()
    {
        self::bootLang();

        $texts = [];
        foreach(self::TOOL_TEXTS as $key)
        {
            $texts[$key] = Text::get('sslTools', $key);
        }

        return $texts;
    }

    const TOOL_TEXTS = ['title', 'intro', 'csrDecoder', 'decode', 'sans', 'key', 'bit', 'certDecoder', 'subject', 'issuer', 'names',
                        'valid', 'daysLeft', 'keySignature', 'serial', 'keyMatch', 'keyMatchIntro', 'certificatePem', 'csrPem',
                        'keyPem', 'compare', 'match', 'noMatch', 'converter', 'pem2der', 'der2pem', 'pem2pfx', 'pfx2pem', 'file',
                        'chainPem', 'keyPfx', 'pfxPassword', 'convert', 'generator', 'generatorIntro', 'commonName', 'organization',
                        'department', 'city', 'state', 'country', 'email', 'keySize', 'generate', 'csr', 'privateKeySave', 'checker',
                        'check', 'covers', 'notCovers', 'serverCertificate', 'chainCertificate'];

    protected static function bootLang()
    {
        // the client texts are the server module's (english + the client's language + langs/overrides)
        require_once dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'servers' . DIRECTORY_SEPARATOR . 'TSSGGSModule' . DIRECTORY_SEPARATOR . 'Boot.php';
    }
}
