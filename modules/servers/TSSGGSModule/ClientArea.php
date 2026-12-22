<?php

namespace TSSGGSModule\Server;

use TSSGGSModule\Server\app\Client\Home;

/**
 * The module's part of the client area service page (TSSGGSModule_ClientArea).
 *
 * A page is a method of app\Client\Home named <action>HTML, a background call (the page's own scripts, ?json=1) one
 * named <action>JSON; "mod-action" names it, "index" when empty. Both get the request with the service WHMCS checked
 * the owner of; a page answers ['tpl' => template under templates/client/pages, 'vars' => [...]], a call an array
 * (success / error / data).
 */
class ClientArea
{
    /**
     * Actions a user of the client account (WHMCS 8 users / sub-accounts) may run only with that WHMCS permission:
     * orders = new purchases and invoices, productsso = single sign-on, manageproducts = everything else that changes
     * the service or acts at the vendor. Pages and calls that only show the service need no more than seeing it.
     */
    const PERMISSIONS = [
        'buyMoreDomains' => 'orders', 'renew' => 'orders', 'renewOrder' => 'orders', 'upgradeConfigOptions' => 'orders',
        'openCodeGuardDashboard' => 'productsso',
        'cancel' => 'manageproducts', 'cancelSubscription' => 'manageproducts', 'cancelAisSubscription' => 'manageproducts',
        'changeAisInstallMethod' => 'manageproducts', 'changeApprovalMethod' => 'manageproducts', 'confirmLei' => 'manageproducts',
        'createAis' => 'manageproducts', 'createCodeGuard' => 'manageproducts', 'createCodeSigning' => 'manageproducts',
        'createDocumentSigning' => 'manageproducts', 'createLei' => 'manageproducts', 'createMarkCertificate' => 'manageproducts',
        'createPci' => 'manageproducts', 'createSmime' => 'manageproducts', 'createSubscription' => 'manageproducts',
        'generateCSR' => 'manageproducts', 'installCertificate' => 'manageproducts', 'reissueSSL' => 'manageproducts',
        'removeDomain' => 'manageproducts', 'resendValidationEmail' => 'manageproducts', 'revalidate' => 'manageproducts',
        'sendCertificate' => 'manageproducts', 'stopAisAutoRenewal' => 'manageproducts', 'stopAutoRenewal' => 'manageproducts',
        'submitSslConfiguration' => 'manageproducts', 'updateCodeGuardContact' => 'manageproducts',
    ];

    /** text group the page templates start in ($_LANG['serverCA']['home'] of langs/*.php) */
    const TEXT_BASE = ['serverCA', 'home'];

    /** The answer WHMCS renders: templates/client/main.tpl around the page */
    public static function page(array $params, array $input): array
    {
        $vars = [
            'assetsURL'   => self::assetsUrl(),
            'mainJSONURL' => 'clientarea.php?action=productdetails&id=' . (int)$params['serviceid'] . '&json=true',
            'content'     => '',
            'success'     => false,
            'error'       => false,
        ];
        try
        {
            $result = self::run(self::action($input) . 'HTML', $params, $input);
            if(empty($result['tpl']))
            {
                throw new \RuntimeException('The page gave no template');
            }
            $pageVars        = (array)($result['vars'] ?? []);
            $vars['content'] = View::render('pages/' . $result['tpl'], $pageVars, self::TEXT_BASE);
            $vars['success'] = $pageVars['success'] ?? false;
            $vars['error']   = $pageVars['error'] ?? false;
        }
        catch(\Throwable $e)
        {
            $vars['error'] = Text::get('generalError') . self::reference($e);
        }

        return ['templatefile' => 'templates/client/main', 'vars' => $vars];
    }

    /** The answer of a background call: always JSON, never HTML */
    public static function json(array $params, array $input): string
    {
        $content = [];
        try
        {
            $result = (array)self::run(self::action($input) . 'JSON', $params, $input);
            if(!empty($result['error']))
            {
                $content['error']  = $result['error'];
                $content['result'] = 'error';
            }
            elseif(!empty($result['success']))
            {
                $content['success'] = $result['success'];
                $content['result']  = 'success';
            }
            $content['data'] = $result;
        }
        catch(\Throwable $e)
        {
            $content['result'] = 'error';
            $content['error']  = (self::forClient($e) ? $e->getMessage() : Text::get('generalError')) . self::reference($e);
        }

        return json_encode($content, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /** URL of templates/client/assets, relative to the WHMCS client area */
    public static function assetsUrl(): string
    {
        return 'modules/servers/' . basename(__DIR__) . '/templates/client/assets';
    }

    protected static function action(array $input): string
    {
        $action = (string)($input['mod-action'] ?? '');

        return preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $action) ? $action : 'index';
    }

    /**
     * Only a public instance method of the page class itself is an address: a helper or an inherited method is not
     */
    protected static function run(string $method, array $params, array $input)
    {
        if(!method_exists(Home::class, $method))
        {
            throw new \RuntimeException('Unknown action');
        }
        $reflection = new \ReflectionMethod(Home::class, $method);
        if(!$reflection->isPublic() || $reflection->isStatic())
        {
            throw new \RuntimeException('Unknown action');
        }
        $permission = self::PERMISSIONS[preg_replace('/(HTML|JSON)$/', '', $method)] ?? null;
        if($permission !== null && !self::userMay($permission, (int)($params['userid'] ?? 0)))
        {
            throw new \RuntimeException(Text::get('noPermissionForAction'));
        }
        $input['params'] = $params;
        // the service WHMCS checked the owner of, never the request's own "id"
        $input['id']     = (int)$params['serviceid'];

        return (new Home())->{$method}($input);
    }

    /**
     * Whether the logged-in user has the WHMCS permission on the client account (the account owner has all of them).
     * Read from the user's own link to the account: \WHMCS\User\Client::hasPermission() exists but only throws "not
     * implemented" (WHMCS 9.1). WHMCS before 8 has no users: its client login is the owner.
     */
    protected static function userMay(string $permission, int $clientId): bool
    {
        if(!class_exists(\WHMCS\Authentication\CurrentUser::class))
        {
            return true;
        }
        $current = new \WHMCS\Authentication\CurrentUser();
        $user    = $current->user();
        if(!$user)
        {
            // an administrator working in the client area ("Login as Owner"), nobody else gets here without a user
            return (bool)$current->isMasqueradingAdmin();
        }

        return self::userHasPermission($user, $permission, $clientId);
    }

    /** @param object $user a \WHMCS\User\User */
    protected static function userHasPermission($user, string $permission, int $clientId): bool
    {
        $client = $user->clients()->where('tblclients.id', $clientId)->first();

        return $client !== null && (bool)$client->pivot->getPermissions()->hasPermission($permission);
    }

    /**
     * Whether an error's text is meant for the client: the module's messages are; a database error or a PHP error
     * (its SQL, file paths, class names) is logged and the client gets the general error
     */
    protected static function forClient(\Throwable $e): bool
    {
        if($e->getMessage() === '')
        {
            return false;
        }
        if($e instanceof \Error || $e instanceof \PDOException || $e instanceof \Illuminate\Database\QueryException)
        {
            try
            {
                \TSSGGSModule\App\Libs\Logs\Logger::error('Client area error: ' . $e->getMessage(), \TSSGGSModule\App\Libs\Support\LogContext::exception($e));
            }
            catch(\Throwable $ignored)
            {
            }

            return false;
        }

        return true;
    }

    /** " Reference: <token>" of an error the module logged, so support can find it */
    protected static function reference(\Throwable $e): string
    {
        return method_exists($e, 'getToken') ? ' ' . Text::get('token') . $e->getToken() : '';
    }
}
