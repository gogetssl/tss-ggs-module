<?php

namespace TSSGGSModule\App\Pages\Admin;

use TSSGGSModule\App\Kernel\Page;
use TSSGGSModule\App\Kernel\Response;
use TSSGGSModule\App\Libs\Certificates\ClientOrganizations;

/**
 * The actions of the "OV / EV organizations" box on the admin client summary (Hooks/AdminAreaClientSummaryPage,
 * M-08): link an organisation that exists at DigiCert to the client, or remove one from the client's list. Both go
 * back to the client summary, where the box shows the message once. The page has no view of its own.
 */
class Organizations extends Page
{
    const LANG = 'admin.organizations';

    /** session key of the message shown in the box */
    const MESSAGE = 'tssggs_organizations_message';

    public function index()
    {
        return Response::redirect('clients.php');
    }

    /** POST client_id, remote_id */
    public function postLink()
    {
        $clientId = $this->request->int('client_id');
        try
        {
            $organization = ClientOrganizations::link($clientId, $this->request->int('remote_id'));
            $others       = ClientOrganizations::alsoLinkedTo($organization);
            self::message($this->t('linked', ['name' => (string)$organization->name])
                . ($others ? ' ' . $this->t('alsoLinked', ['clients' => '#' . implode(', #', $others)]) : ''), 'ok');
        }
        catch(\InvalidArgumentException $e)
        {
            self::message($e->getMessage(), 'bad');
        }

        return self::back($clientId);
    }

    /** POST client_id, id */
    public function postUnlink()
    {
        $clientId = $this->request->int('client_id');
        $done     = ClientOrganizations::delete($clientId, $this->request->int('id'));
        self::message($this->t($done ? 'removed' : 'notFound'), $done ? 'ok' : 'bad');

        return self::back($clientId);
    }

    /** the message for the box, taken once */
    public static function takeMessage(): ?array
    {
        $message = $_SESSION[self::MESSAGE] ?? null;
        unset($_SESSION[self::MESSAGE]);

        return is_array($message) ? $message : null;
    }

    protected static function message(string $text, string $tone): void
    {
        $_SESSION[self::MESSAGE] = ['text' => $text, 'tone' => $tone];
    }

    protected static function back(int $clientId): Response
    {
        return Response::redirect('clientssummary.php?userid=' . $clientId);
    }
}
