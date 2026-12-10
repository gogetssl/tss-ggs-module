<?php

namespace TSSGGSModule\Server\app\Client\Parts;

use TSSGGSModule\Server\app\models\whmcs\Client;
use TSSGGSModule\Server\app\models\whmcs\Order;
use TSSGGSModule\Server\app\models\whmcs\Product;
use TSSGGSModule\Server\app\models\whmcs\SSL;
use TSSGGSModule\Server\app\models\whmcs\Service;
use TSSGGSModule\Server\app\services\InvoiceRenew;
use TSSGGSModule\Server\Text;
use TSSGGSModule\App\Libs\AutoInstall\Cpanel;
use TSSGGSModule\App\Libs\Certificates\CertificateService;
use TSSGGSModule\App\Libs\Support\ClientText;

/**
 * Service actions on an SSL certificate: install on cPanel, renew, cancel.
 * Part of SslCertificatePages (used there as a trait).
 */
trait SslServiceActions
{
    /**
     * "Install on server" - installs the issued certificate on the client's cPanel account
     */
    public function installCertificateHTML($input, $vars = [])
    {
        $serviceId = (int)$input['id'];

        try
        {
            $this->requireCsrfToken();
            CertificateService::requireUsable($serviceId);
            if(!$this->acquireServiceLock($serviceId))
            {
                throw new \Exception(Text::get('sslConfigInProgress'));
            }
            try
            {
                CertificateService::installOnCpanel($serviceId, isset($input['install_domain']) ? $input['install_domain'] : '', isset($input['private_key']) ? $input['private_key'] : '');
            }
            finally
            {
                $this->releaseServiceLock($serviceId);
            }
            $_SESSION['mod-success'] = Text::get('install_success');
        }
        catch(\Exception $e)
        {
            $_SESSION['mod-error'] = Text::get('install_error') . ' ' . $e->getMessage();
        }

        redir('action=productdetails&id=' . $serviceId, 'clientarea.php');
    }

    /**
     * The Renew button's rules, checked again when it is used: an open service, a renewal the settings offer
     * (before / after the due date), and a price. A renewal for 0.00 would be paid at once and order again at the
     * vendor, as often as it is asked for.
     */
    private function requireRenewable($serviceId)
    {
        $unavailable = ClientText::get('renewNotAvailable', 'This certificate can not be renewed here at the moment.');
        if(!CertificateService::serviceOpen($serviceId))
        {
            throw new \Exception(ClientText::get('certificateNotAvailable', 'The certificate is not available: the service has been cancelled or terminated.'));
        }
        $service = Service::where('id', $serviceId)->first(['nextduedate', 'amount']);
        if(!$service || (float)$service->amount <= 0)
        {
            throw new \Exception($unavailable);
        }
        $settings = (array)((new \TSSGGSModule\App\Repositories\Whmcs\AddonModuleRepository())->getModuleConfiguration()['sslSettings'] ?? []);
        $due      = strtotime((string)$service->nextduedate);
        $past     = $due !== false && $due > 0 && strtotime(date('Y-m-d')) > $due;
        if(empty($settings[$past ? 'visibleRenewButtonAfterExpiration' : 'visibleRenewButtonBeforeExpiration']))
        {
            throw new \Exception($unavailable);
        }
    }

    public function renewHTML($input, $vars = [])
    {
        global $CONFIG;

        try
        {
            $this->requireCsrfToken();
            $this->requireRenewable((int)$input['id']);

            list($invoiceId, $created) = (new InvoiceRenew())->getOrCreateInvoice((int)$input['id']);

            $_SESSION['mod-success'] = Text::get($created ? 'renew_invoice_generated' : 'renew_exists') . ' <a target="_blank" href="' . $CONFIG['SystemURL'] . '/viewinvoice.php?id=' . (int)$invoiceId . '">' . Text::get('Click here to view the invoice') . '</a>';
            redir('action=productdetails&id=' . $input['id'], 'clientarea.php');

        }
        catch(\Exception $e)
        {

            $_SESSION['mod-error'] = \TSSGGSModule\App\Libs\Support\VendorError::forClient($e->getMessage(), (int)($input['id'] ?? 0));
            redir('action=productdetails&id=' . $input['id'], 'clientarea.php');

        }


    }

    public function cancelHTML($input, $vars = [])
    {
        try
        {
            $this->requireCsrfToken();
        }
        catch(\Exception $e)
        {
            $_SESSION['mod-error'] = \TSSGGSModule\App\Libs\Support\VendorError::forClient($e->getMessage(), (int)($input['id'] ?? 0));
            redir('action=productdetails&id=' . (int)$input['id'], 'clientarea.php');
        }
        // the same cancellation as Terminate / admin "Cancel Order" (vendor order, stored statuses, WHMCS SSL order,
        // AutoInstall tasks), then the service itself
        try
        {
            if(!CertificateService::serviceOpen((int)$input['id']))
            {
                throw new \Exception(ClientText::get('certificateNotAvailable', 'The certificate is not available: the service has been cancelled or terminated.'));
            }
            CertificateService::cancel((int)$input['id'], 'Cancelled by customer');
            Service::where('id', (int)$input['id'])->update(['domainstatus' => 'Cancelled']);
            // a product addon's certificate: the addon is billed no more either (M-14)
            \TSSGGSModule\App\Libs\Certificates\AddonCertificates::followEnd((int)$input['id'], 'Cancelled');
            CertificateService::forgetPrivateKeys((int)$input['id']);
        }
        catch(\Exception $e)
        {
            $_SESSION['mod-error'] = \TSSGGSModule\App\Libs\Support\VendorError::forClient($e->getMessage(), (int)($input['id'] ?? 0));
        }

        redir('action=productdetails&id=' . (int)$input['id'], 'clientarea.php');
    }
}
