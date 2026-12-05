<?php

// only through WHMCS: a direct request gets nothing (no output, no error with the server path)
if(!defined('WHMCS'))
{
    http_response_code(403);
    exit;
}


use TSSGGSModule\App\Kernel\Lang;
use TSSGGSModule\App\Libs\Certificates\ClientOrganizations;
use TSSGGSModule\App\Libs\Support\Html;

// the client's OV / EV organisations (M-08) on the admin client summary page; nothing when the client has none
/** @var \TSSGGSModule\App\Kernel\Hooks $hookManager (set by the file that loads the hooks) */
$hookManager->register(
    function($vars) {
        try
        {
            $organizations = ClientOrganizations::forClient((int)($vars['userid'] ?? 0));
            if(!$organizations)
            {
                return '';
            }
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
                    : Html::e(Lang::text('admin.organizations.notSubmitted'));
                $rows .= '<tr><td>' . Html::e((string)$organization->name) . '</td>'
                    . '<td>' . Html::e(implode(', ', array_filter([(string)$organization->city, (string)$organization->country], 'strlen'))) . '</td>'
                    . '<td>' . $remote . '</td>'
                    . '<td>' . ($validations ? implode('<br>', $validations) : Html::e((string)$organization->status)) . '</td></tr>';
            }

            return '<div class="clientssummarybox" style="margin-top:15px;"><div class="title">' . Html::e(Lang::text('admin.organizations.title')) . '</div>'
                . '<table class="clientssummarystats" width="100%" cellspacing="0" cellpadding="2">'
                . '<tr><th>' . Html::e(Lang::text('admin.organizations.name')) . '</th><th>' . Html::e(Lang::text('admin.organizations.location')) . '</th>'
                . '<th>' . Html::e(Lang::text('admin.organizations.digicertId')) . '</th><th>' . Html::e(Lang::text('admin.organizations.validations')) . '</th></tr>'
                . $rows . '</table></div>';
        }
        catch(\Throwable $e)
        {
            return '';
        }
    },
    100
);
