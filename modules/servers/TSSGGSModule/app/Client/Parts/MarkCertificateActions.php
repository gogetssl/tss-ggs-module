<?php

namespace TSSGGSModule\Server\app\Client\Parts;

use TSSGGSModule\Server\app\models\whmcs\SSL;
use TSSGGSModule\Server\Text;
use TSSGGSModule\App\Libs\ProductLines\MarkCertificateService;

/**
 * Mark certificates (VMC / CMC): the service page with the enrolment link while the client has not completed the
 * enrolment, the order status after it, and "order again" when the invite could not be bought at setup.
 * Part of the client area controller (clientarea\home).
 */
trait MarkCertificateActions
{
    /**
     * Service page. There is no order form: the invite is bought with the service and the client enrols on the
     * certificate authority's page.
     */
    private function indexMarkCertificateHTML($input, $vars = [])
    {
        $serviceId = (int)$input['params']['serviceid'];
        $ssl       = SSL::getByServiceId($serviceId);
        if(!$ssl)
        {
            throw new \Exception(Text::get('smimeNotInitialized'));
        }

        $vars = $this->smimeBaseVars($input, $vars);

        $stored = MarkCertificateService::stored($serviceId);
        $vars['refreshError'] = '';
        if(MarkCertificateService::refreshDue($stored))
        {
            try
            {
                $stored = MarkCertificateService::refresh($serviceId);
            }
            catch(\Exception $e)
            {
                $vars['refreshError'] = \TSSGGSModule\App\Libs\Support\VendorError::forClient($e->getMessage(), (int)$serviceId);
            }
        }

        $status = strtolower((string)($stored['status'] ?? ''));
        $tones  = ['active' => 'ok', 'incomplete' => 'warn', 'processing' => 'wait', 'pending' => 'wait', 'unpaid' => 'warn',
                   'failed' => 'bad', 'rejected' => 'bad', 'revoked' => 'bad', 'cancelled' => 'off', 'refunded' => 'off', 'expired' => 'off'];

        $vars['mcOrdered']        = !empty($stored['itemId']);
        $vars['mcStatus']         = $status;
        $vars['mcStatusText']     = $status === 'incomplete' ? $this->mcText('mcStatusIncomplete', 'Waiting for your enrolment') : $this->smimeStatusText($status);
        $vars['mcTone']           = $vars['mcOrdered'] ? ($tones[$status] ?? 'wait') : 'warn';
        $vars['mcEnrollmentLink'] = MarkCertificateService::enrollmentLink($stored);
        $vars['mcItemId']         = (int)($stored['itemId'] ?? 0);
        $vars['mcVendorOrderId']  = (string)($stored['vendorOrderId'] ?? '');
        $vars['mcTerm']           = (int)($stored['term'] ?? 0);
        $vars['mcValidFrom']      = $this->smimeDate($stored['validFrom'] ?? '');
        $vars['mcValidTill']      = $this->smimeDate($stored['validTill'] ?? '');
        $vars['mcOrderedAt']      = $this->smimeDate($stored['orderedAt'] ?? '');
        // the additional domains bought with the invite (the client names them on the enrolment page)
        $sans                     = (array)($stored['san'] ?? ($stored['request']['domains'] ?? []));
        $vars['mcSans']           = (int)($sans['single'] ?? 0);
        $vars['mcSansWildcard']   = (int)($sans['wildcard'] ?? 0);
        // after the enrolment: the domains with their approval, the mark and the logo (MarkLogos)
        $vars['mcDomains']        = array_values(array_filter((array)($stored['domains'] ?? []), 'is_array'));
        $mark                     = (array)($stored['mark'] ?? []);
        $vars['mcMark']           = $mark && (($mark['type'] ?? '') !== '' || ($mark['citation'] ?? '') !== '' || array_filter((array)($mark['registration'] ?? []))) ? $mark : [];
        if($vars['mcMark'])
        {
            $type                        = (string)($mark['type'] ?? '');
            $vars['mcMark']['typeLabel'] = $type !== '' ? $this->mcText('mcMarkType_' . $type, MarkCertificateService::markTypeLabel($type)) : '';
        }
        $vars['mcLogo']           = $vars['mcOrdered'] ? \TSSGGSModule\App\Libs\ProductLines\MarkLogos::dataUri($serviceId) : '';
        $vars['mcLogoLink']       = MarkCertificateService::logoLink($stored);
        // the organization and its contacts from the enrolment (empty until the client entered them)
        $org                      = (array)($stored['organization'] ?? []);
        $vars['mcOrg']            = ($org['name'] ?? '') !== '' ? $org : [];
        if($vars['mcOrg'])
        {
            $vars['mcOrg']['addressLines'] = array_values(array_filter([
                (string)($org['address'] ?? ''),
                (string)($org['address2'] ?? ''),
                trim(implode(' ', array_filter([(string)($org['postalCode'] ?? ''), (string)($org['locality'] ?? '')], 'strlen'))),
                implode(', ', array_filter([(string)($org['state'] ?? ''), (string)($org['country'] ?? '')], 'strlen')),
            ], 'strlen'));
        }
        $vars['mcContacts']       = [];
        foreach(['administrator' => ['mcContactAdmin', 'Administrator'], 'technical' => ['mcContactTech', 'Technical contact']] as $role => list($key, $default))
        {
            $contact = (array)($stored['contacts'][$role] ?? []);
            $name    = trim(($contact['firstName'] ?? '') . ' ' . ($contact['lastName'] ?? ''));
            if($name !== '' || ($contact['email'] ?? '') !== '')
            {
                $vars['mcContacts'][] = ['label' => $this->mcText($key, $default), 'name' => $name, 'title' => (string)($contact['title'] ?? ''),
                                         'email' => (string)($contact['email'] ?? ''), 'phone' => (string)($contact['phone'] ?? '')];
            }
        }
        // where the order stands: 2 enrolment, 3 validation, 4 issued (0 = not shown: closed or failed)
        $vars['mcStep']           = !$vars['mcOrdered'] ? 0 : ($status === 'incomplete' ? 2 : ($status === 'active' ? 4 : (in_array($status, ['pending', 'processing'], true) ? 3 : 0)));
        // the invite is bought at setup; when that failed the client can order it here
        $vars['mcCanOrder']       = !$vars['mcOrdered'] && $ssl->status === 'Awaiting Configuration' && ($input['params']['status'] ?? '') === 'Active';
        $vars['flashSuccess']     = $_SESSION['mod-success'] ?? '';
        $vars['flashError']       = $_SESSION['mod-error'] ?? '';
        unset($_SESSION['mod-success'], $_SESSION['mod-error']);

        return ['tpl' => 'home_mc', 'vars' => $vars];
    }

    /** "Order now": the invite could not be bought when the service was set up */
    public function createMarkCertificateJSON($input, $vars = [])
    {
        $this->requireCsrfToken();
        $serviceId = (int)$input['params']['serviceid'];
        if(!MarkCertificateService::isMarkCertificateWhmcsProduct((int)$input['params']['pid']))
        {
            throw new \Exception($this->mcText('mcNotMcProduct', 'This service is not a mark certificate.'));
        }
        if(($input['params']['status'] ?? '') !== 'Active')
        {
            throw new \Exception(Text::get('smimeServiceNotActive'));
        }
        if(!$this->acquireServiceLock($serviceId))
        {
            throw new \Exception($this->mcText('mcAlreadyOrdered', 'The certificate has already been ordered.'));
        }
        try
        {
            MarkCertificateService::create($serviceId);
        }
        finally
        {
            $this->releaseServiceLock($serviceId);
        }
        MarkCertificateService::sendEnrollmentEmail($serviceId);

        return ['success' => true, 'message' => $this->mcText('mcOrderedSuccessfully', 'Ordered. Complete the enrolment with the link on this page.')];
    }

    public function refreshMarkCertificateDetailsJSON($input, $vars = [])
    {
        $this->requireCsrfToken();
        $serviceId = (int)$input['params']['serviceid'];
        if(!MarkCertificateService::isOrdered($serviceId))
        {
            throw new \Exception($this->mcText('mcNotOrderedYet', 'The certificate has not been ordered yet.'));
        }
        MarkCertificateService::refresh($serviceId);

        return ['success' => true, 'message' => Text::get('smimeDetailsRefreshed')];
    }

    /** a client text of the mark certificate page, with an English fallback when the language file has no such key */
    private function mcText($key, $default)
    {
        $text = Text::get('serverCA', 'home', $key);

        return (!is_string($text) || $text === '' || strpos($text, $key) !== false) ? $default : $text;
    }
}
