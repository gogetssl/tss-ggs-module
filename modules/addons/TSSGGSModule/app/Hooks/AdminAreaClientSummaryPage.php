<?php

// only through WHMCS: a direct request gets nothing (no output, no error with the server path)
if(!defined('WHMCS'))
{
    http_response_code(403);
    exit;
}


use TSSGGSModule\App\Kernel\Lang;
use TSSGGSModule\App\Kernel\Page;
use TSSGGSModule\App\Libs\Certificates\ClientOrganizations;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use TSSGGSModule\App\Libs\Support\Html;
use TSSGGSModule\App\Pages\Admin\Organizations;

// the client's OV / EV organisations (M-08) on the admin client summary page: the list, remove one, link one that
// exists at DigiCert (TheSSLStore connected only); nothing when there is neither a list nor TheSSLStore
/** @var \TSSGGSModule\App\Kernel\Hooks $hookManager (set by the file that loads the hooks) */
$hookManager->register(
    function($vars) {
        try
        {
            $clientId      = (int)($vars['userid'] ?? 0);
            $organizations = ClientOrganizations::forClient($clientId);
            $tss           = SSLTrustCenterApi::credentialsOf('tss');
            if(!$organizations && $tss === null)
            {
                return '';
            }
            $text  = function(string $key, array $replace = []) {
                return Html::e(Lang::text('admin.organizations.' . $key, $replace));
            };
            $token = function_exists('generate_token') ? \generate_token('form') : '';

            $rows = '';
            foreach($organizations as $organization)
            {
                $validations = [];
                foreach(ClientOrganizations::validationSummary((array)$organization->validations) as $line)
                {
                    $validations[] = Html::e($line['label'] . ': ' . $line['status'] . ($line['until'] !== '' ? ' (' . $line['until'] . ')' : ''));
                }
                $remote = (int)$organization->remote_id > 0
                    ? Html::e('#' . (int)$organization->remote_id . ((bool)$organization->remote_sandbox ? ' (sandbox)' : ''))
                    : $text('notSubmitted');
                $remove = '<form method="post" action="' . Html::e(Page::pageUrl('organizations', 'unlink')) . '" style="display:inline;" onsubmit="return confirm(this.getAttribute(\'data-confirm\'));" data-confirm="' . $text('removeConfirm') . '">'
                    . $token . '<input type="hidden" name="client_id" value="' . $clientId . '"><input type="hidden" name="id" value="' . (int)$organization->id . '">'
                    . '<button type="submit" class="btn btn-default btn-xs">' . $text('remove') . '</button></form>';
                $rows .= '<tr><td>' . Html::e((string)$organization->name) . '</td>'
                    . '<td>' . Html::e(implode(', ', array_filter([(string)$organization->city, (string)$organization->country], 'strlen'))) . '</td>'
                    . '<td>' . $remote . '</td>'
                    . '<td>' . ($validations ? implode('<br>', $validations) : Html::e((string)$organization->status)) . '</td>'
                    . '<td style="text-align:right;">' . $remove . '</td></tr>';
            }

            $message = Organizations::takeMessage();
            $html    = '<div class="clientssummarybox" style="margin-top:15px;"><div class="title">' . $text('title') . '</div>';
            if($message)
            {
                $html .= '<div class="alert alert-' . ($message['tone'] === 'ok' ? 'success' : 'danger') . '" style="margin:5px 0;">' . Html::e($message['text']) . '</div>';
            }
            if($rows !== '')
            {
                $html .= '<table class="clientssummarystats" width="100%" cellspacing="0" cellpadding="2">'
                    . '<tr><th>' . $text('name') . '</th><th>' . $text('location') . '</th><th>' . $text('digicertId') . '</th><th>' . $text('validations') . '</th><th></th></tr>'
                    . $rows . '</table>';
            }
            if($tss !== null)
            {
                $html .= '<form method="post" action="' . Html::e(Page::pageUrl('organizations', 'link')) . '" class="form-inline" style="margin-top:8px;">'
                    . $token . '<input type="hidden" name="client_id" value="' . $clientId . '">'
                    . '<label style="font-weight:normal;margin-right:5px;" for="tssggs-org-link">' . $text('linkLabel', ['mode' => $tss[2] ? 'sandbox' : 'live']) . '</label> '
                    . '<input type="number" min="1" class="form-control input-sm" id="tssggs-org-link" name="remote_id" style="width:120px;" required> '
                    . '<button type="submit" class="btn btn-default btn-sm">' . $text('link') . '</button>'
                    . '<div class="help-block" style="margin:4px 0 0;">' . $text('linkHelp') . '</div></form>';
            }

            return $html . '</div>';
        }
        catch(\Throwable $e)
        {
            return '';
        }
    },
    100
);
