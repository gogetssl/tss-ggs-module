<?php

namespace __MODULE__\App\Cron;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use WHMCS\Database\Capsule;

/**
 * Smoke test: the client area's permission check (__MODULE__\Server\ClientArea) asks this WHMCS for real. The account
 * owner may do everything; a user with "products" only (set in a transaction that is rolled back) may not.
 */
class SmokePermissions extends \__MODULE__\App\Kernel\Console\Command
{
    protected $name        = 'SmokePermissions';
    protected $description = 'smoke test';
    protected $help        = 'smoke test';

    protected function process(InputInterface $input, OutputInterface $output, SymfonyStyle $io)
    {
        require_once ROOTDIR . '/modules/servers/__MODULE__/Boot.php';
        $row = Capsule::table('tblusers_clients')->where('owner', 1)->first(['id', 'auth_user_id', 'client_id']);
        if(!$row)
        {
            echo "no client account with an owner: not checked\n";

            return;
        }
        $ask = \Closure::bind(static function($permission) use ($row) {
            return self::userHasPermission(\WHMCS\User\User::find($row->auth_user_id), $permission, (int)$row->client_id);
        }, null, \__MODULE__\Server\ClientArea::class);

        $permissions = array_values(array_unique(\__MODULE__\Server\ClientArea::PERMISSIONS));
        $owner       = array_map($ask, $permissions);
        Capsule::connection()->beginTransaction();
        try
        {
            Capsule::table('tblusers_clients')->where('id', $row->id)->update(['owner' => 0, 'permissions' => 'products']);
            $limited = array_map($ask, $permissions);
            $view    = $ask('products');
        }
        finally
        {
            Capsule::connection()->rollBack();
        }
        $ok = !in_array(false, $owner, true) && !in_array(true, $limited, true) && $view;
        echo ($ok ? 'ok   ' : 'FAIL ') . 'permissions ' . implode(', ', $permissions) . ': owner ' . json_encode($owner) . ', user with "products" only ' . json_encode($limited) . "\n";
        if(!$ok)
        {
            exit(1);
        }
    }
}
