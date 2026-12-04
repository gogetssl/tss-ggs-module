<?php

namespace TSSGGSModule\App\Cron;

use TSSGGSModule\App\Kernel\Console\Command;
use TSSGGSModule\App\Libs\Certificates\CertificateSyncHelpers;
use TSSGGSModule\App\Libs\Certificates\OrganizationStatus;
use TSSGGSModule\App\Libs\Logs\Logger;
use TSSGGSModule\App\Libs\ProductLines\GatewayOrderService;
use TSSGGSModule\App\Models\CronCheck;
use TSSGGSModule\App\Models\Request;
use TSSGGSModule\App\Repositories\Whmcs\AddonModuleRepository;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Details /services/updates does not report: the domain validation status of each name and the organization
 * validation (OV / EV) of the open certificate orders, read again a few times a day (default every 12 hours).
 * SSLCertificates still picks up every change of an order's own status within minutes; this job keeps what the client
 * area shows between those changes current.
 *
 * Product lines with details of their own (website security services...) take part through a static refreshDetails()
 * on their GatewayOrderService class: service ID => error message.
 */
class OrderDetails extends Command
{
    protected $name = 'OrderDetails';

    protected $description = 'Domain and organization validation details of open orders';

    /** at most this many orders are read per run, the ones read longest ago first */
    const LIMIT = 300;

    protected function setup()
    {
    }

    protected function process(InputInterface $input, OutputInterface $output, SymfonyStyle $io)
    {
        if((new AddonModuleRepository())->checkCron('cron4') === false)
        {
            return;
        }

        $addonConfig = (new AddonModuleRepository())->getModuleConfiguration();
        $failed      = [];

        $orders = CertificateSyncHelpers::getCertificatesQuery()->where('tblsslorders.remoteid', '!=', '')
            ->orderBy('tblsslorders.updated_at', 'asc')->get()->toArray();
        // only orders still open (an issued, cancelled... order has nothing left to validate)
        $statuses = Request::where('name', 'certificate')->whereIn('serviceid', array_column($orders, 'id') ?: [0])->pluck('status', 'serviceid');
        $open     = array_values(array_filter($orders, function($order) use ($statuses) {
            return !in_array((string)($statuses[$order['id']] ?? ''), OrganizationStatus::FINAL, true);
        }));

        $io->writeln('Open orders: ' . count($open) . (count($open) > self::LIMIT ? ' (reading ' . self::LIMIT . ')' : ''));
        foreach(array_slice($open, 0, self::LIMIT) as $order)
        {
            \TSSGGSModule\App\Libs\Support\TraceId::nextItem();
            try
            {
                // the whole order: its domain validation, and the organization of an OV / EV order (OrganizationStatus)
                CertificateSyncHelpers::syncCertificate($order, $addonConfig);
            }
            catch(\Throwable $e)
            {
                \WHMCS\Database\Capsule::table('tblsslorders')->where('serviceid', (int)$order['id'])->update(['updated_at' => date('Y-m-d H:i:s')]);
                $failed[(int)$order['id']] = $e->getMessage();
                $io->writeln('Service #' . (int)$order['id'] . ': ' . $e->getMessage());
                Logger::error($e->getMessage(), \TSSGGSModule\App\Libs\Support\LogContext::exception($e, ['service' => $order['id'], 'cron' => 'OrderDetails']));
            }
        }

        foreach(GatewayOrderService::TYPES as $type)
        {
            if(!method_exists($type, 'refreshDetails'))
            {
                continue;
            }
            try
            {
                foreach($type::refreshDetails() as $serviceId => $message)
                {
                    $failed[$serviceId] = $message;
                }
            }
            catch(\Throwable $e)
            {
                $io->writeln('Error (' . $type::LABEL . '): ' . $e->getMessage());
            }
        }

        CronCheck::updateOrCreate(
            ['type' => 'OrderDetails'],
            ['last_run' => date('Y-m-d H:i:s'), 'last_error' => $failed ? \TSSGGSModule\App\Libs\Support\CronErrors::summary($failed, count($open)) : '']
        );
        $io->success('Finished!');
    }
}
