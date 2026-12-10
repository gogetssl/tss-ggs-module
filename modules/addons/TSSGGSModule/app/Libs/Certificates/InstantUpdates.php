<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Kernel\Kernel;
use TSSGGSModule\App\Libs\Gateway\GatewayException;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use TSSGGSModule\App\Libs\Logs\Logger;
use TSSGGSModule\App\Libs\Support\Edition;
use TSSGGSModule\App\Libs\Support\GeneralSettings;
use TSSGGSModule\App\Repositories\Whmcs\AddonModuleRepository;
use WHMCS\Database\Capsule;

/**
 * Instant updates from GoGetSSL (GW-022 webhooks): when a certificate is issued or a domain validated, GoGetSSL posts
 * the event to webhook.php in the module's folder, and that one certificate is read at once instead of at the next
 * order status sync. The events are only a hint - unsigned, sent once, never repeated: the order status sync
 * (GET /services/updates) stays the reliable sync, so a lost event only means the usual wait.
 *
 * On by default: the order status sync turns them on while a GoGetSSL order waits (ensure()). Settings > CRON turns
 * them on (the gateway pings the URL, then the module sets one webhook per event) and off (deletes the module's own
 * webhooks and keeps them off). A webhook of the account that points elsewhere - set in the GoGetSSL customer
 * portal - is never changed: the administrator removes it there first.
 *
 * Stored in the general settings as "webhooks": [url, ids => [event => webhook ID], at], or [disabled] when the
 * administrator turned them off, or [tried, error] after a failed automatic try.
 */
class InstantUpdates
{
    const VENDOR = 'ggs';

    /** the events the module sets: both can end the wait for a certificate */
    const EVENTS = ['CERTIFICATE_ISSUED', 'DOMAIN_VALIDATED'];

    /** a certificate is read at most once in this many seconds, however many events name it */
    const COOLDOWN = 30;

    /** the receiver: in the module's own folder, so it moves with the module */
    const FILE = 'webhook.php';

    /** the GoGetSSL account is connected (the edition's own or the second vendor) */
    public static function available(): bool
    {
        return in_array(self::VENDOR, Edition::vendors(), true) && SSLTrustCenterApi::credentialsOf(self::VENDOR) !== null;
    }

    /** @return string the address GoGetSSL posts to */
    public static function url(): string
    {
        $system = rtrim((string)Capsule::table('tblconfiguration')->where('setting', 'SystemURL')->value('value'), '/');

        return $system . '/modules/addons/' . Kernel::module() . '/' . self::FILE;
    }

    /** @return array [url, ids => [event => id], at] - empty when off */
    public static function stored(): array
    {
        $stored = GeneralSettings::get('webhooks');

        return is_array($stored) && !empty($stored['ids']) ? $stored : [];
    }

    public static function isOn(): bool
    {
        return self::stored() !== [];
    }

    /**
     * Sets the webhooks: the gateway first checks that the address answers, then one webhook per event. The module's
     * own webhooks of an earlier address (WHMCS moved) are replaced.
     * @throws \RuntimeException with the text for the administrator
     */
    public static function turnOn(): void
    {
        $api = self::api();
        $url = self::url();
        if(!preg_match('#^https://#i', $url))
        {
            throw new \RuntimeException('The WHMCS System URL must start with https:// for GoGetSSL to post to it: ' . $url);
        }

        // the gateway refuses a ping that got no right answer (e.g. "Webhook ping failed: HTTP 401.")
        try
        {
            $reached = $api->pingWebhook($url, bin2hex(random_bytes(16)));
            $reason  = '';
        }
        catch(GatewayException $e)
        {
            $reached = false;
            $reason  = ' (' . $e->getMessage() . ')';
        }
        if(!$reached)
        {
            throw new \RuntimeException('GoGetSSL could not reach ' . $url . $reason . '. The address must be public: no password or IP restriction on it.');
        }

        $ours    = array_map('intval', (array)(self::stored()['ids'] ?? []));
        $ids     = [];
        $add     = array_flip(self::EVENTS);
        $foreign = [];
        foreach($api->webhooks() as $hook)
        {
            $event = (string)($hook['event'] ?? '');
            $id    = (int)($hook['id'] ?? 0);
            if(!isset($add[$event]))
            {
                continue;
            }
            if((string)($hook['url'] ?? '') === $url)
            {
                $ids[$event] = $id;
                unset($add[$event]);
            }
            elseif(in_array($id, $ours, true))
            {
                // ours, for an address the module had before: replaced below
                $api->deleteWebhook($id);
            }
            else
            {
                $foreign[] = $event . ' → ' . (string)($hook['url'] ?? '');
            }
        }
        if($foreign)
        {
            throw new \RuntimeException('Your GoGetSSL account already sends these events elsewhere: ' . implode(', ', $foreign) . '. Remove those webhooks in your GoGetSSL account first; the module does not change them.');
        }

        if($add)
        {
            $hooks = [];
            foreach(array_keys($add) as $event)
            {
                $hooks[] = ['url' => $url, 'event' => $event];
            }
            foreach($api->addWebhooks($hooks) as $made)
            {
                $ids[(string)$made['event']] = (int)$made['id'];
            }
        }

        self::store(['url' => $url, 'ids' => $ids, 'at' => time()]);
        GeneralSettings::activity('Instant updates from GoGetSSL turned on (' . $url . ')');
    }

    /**
     * On by default: called by the order status sync. While a GoGetSSL TLS order waits, the webhooks are set (and set
     * again for a new WHMCS address) unless the administrator turned them off. A failed try is repeated at most once
     * an hour and shown on Settings > CRON.
     * @return bool the webhooks are on
     */
    public static function ensure(): bool
    {
        $stored = GeneralSettings::get('webhooks');
        $stored = is_array($stored) ? $stored : [];
        if(!empty($stored['disabled']) || !self::available())
        {
            return false;
        }
        $on = !empty($stored['ids']);
        if($on && (string)($stored['url'] ?? '') === self::url())
        {
            return true;
        }
        if(!empty($stored['tried']) && (int)$stored['tried'] > time() - 3600)
        {
            return $on;
        }
        if(!$on && !self::waiting())
        {
            return false;
        }

        try
        {
            self::turnOn();

            return true;
        }
        catch(\Throwable $e)
        {
            self::store(array_merge($stored, ['tried' => time(), 'error' => $e->getMessage()]));
            throw $e;
        }
    }

    /** a GoGetSSL TLS order is waiting for its certificate */
    public static function waiting(): bool
    {
        return CertificateSyncHelpers::getCertificatesQuery()->where('tblproducts.configoption1', 'like', self::VENDOR)->exists();
    }

    /** Deletes the module's own webhooks; one already gone in the GoGetSSL account is no error */
    public static function turnOff(): void
    {
        $stored = self::stored();
        $ours   = array_map('intval', (array)($stored['ids'] ?? []));
        if(self::available())
        {
            $api = self::api();
            $url = self::url();
            foreach($api->webhooks() as $hook)
            {
                $id = (int)($hook['id'] ?? 0);
                if(in_array($id, $ours, true) || ((string)($hook['url'] ?? '') === $url && in_array((string)($hook['event'] ?? ''), self::EVENTS, true)))
                {
                    $api->deleteWebhook($id);
                }
            }
        }
        // kept off: the order status sync does not turn them on again
        self::store(['disabled' => true]);
        GeneralSettings::activity('Instant updates from GoGetSSL turned off');
    }

    /**
     * What Settings > CRON shows: [available, on, url, moved (on, but WHMCS has another address now), at]
     */
    public static function status(): array
    {
        $available = self::available();
        $raw       = GeneralSettings::get('webhooks');
        $raw       = is_array($raw) ? $raw : [];
        $stored    = self::stored();
        $url       = $available ? self::url() : '';

        return [
            'available' => $available,
            'on'        => $stored !== [],
            'url'       => $url,
            'moved'     => $stored !== [] && $url !== '' && (string)($stored['url'] ?? '') !== $url,
            'at'        => !empty($stored['at']) ? date('Y-m-d H:i', (int)$stored['at']) : '',
            // off by the administrator (else the order status sync turns them on while an order waits)
            'disabled'  => !empty($raw['disabled']),
            // the last automatic try failed
            'error'     => $stored === [] ? (string)($raw['error'] ?? '') : '',
            'errorAt'   => $stored === [] && !empty($raw['tried']) ? date('Y-m-d H:i', (int)$raw['tried']) : '',
        ];
    }

    /**
     * An event posted to webhook.php (not PING, which webhook.php answers itself). Never trusted: it only names an
     * order, which is then read from the gateway like the order status sync does.
     * @return string what was done, for the log
     */
    public static function receive(array $event): string
    {
        $name = (string)($event['event'] ?? '');
        if(!in_array($name, self::EVENTS, true) || !self::isOn())
        {
            return 'ignored ' . $name;
        }
        // TLS certificates only: the other orders have their own refresh in the order status sync
        if(isset($event['category']) && $event['category'] !== 'tls')
        {
            return 'ignored ' . $name . ' (' . (string)$event['category'] . ')';
        }
        $ids = [];
        foreach(['item_id', 'order_id'] as $key)
        {
            if(isset($event[$key]) && ctype_digit((string)$event[$key]) && (int)$event[$key] > 0)
            {
                $ids[] = (string)(int)$event[$key];
            }
        }
        if(!$ids)
        {
            return 'ignored ' . $name . ' (no order)';
        }

        $row = CertificateSyncHelpers::getCertificatesQuery()
            ->whereIn('tblsslorders.remoteid', $ids)
            ->where('tblproducts.configoption1', 'like', self::VENDOR)
            ->first();
        if(!$row)
        {
            // not an order of this WHMCS, or not waiting any more
            return 'ignored ' . $name . ' (no waiting service for ' . implode('/', $ids) . ')';
        }
        $certificate = $row->toArray();
        $serviceId   = (int)$certificate['id'];

        $updated = Capsule::table('tblsslorders')->where('serviceid', $serviceId)->value('updated_at');
        if($updated && strtotime((string)$updated) > time() - self::COOLDOWN)
        {
            return 'skipped ' . $name . ' for service #' . $serviceId . ' (read moments ago)';
        }

        try
        {
            $status = CertificateSyncHelpers::syncCertificate($certificate, (new AddonModuleRepository())->getModuleConfiguration());
            CertificateSyncHelpers::clearAwaitingConfiguration($serviceId);
        }
        catch(\Throwable $e)
        {
            Capsule::table('tblsslorders')->where('serviceid', $serviceId)->update(['updated_at' => date('Y-m-d H:i:s')]);
            Logger::error('Instant update (' . $name . '): ' . $e->getMessage(), ['service' => $serviceId]);

            return 'failed ' . $name . ' for service #' . $serviceId;
        }
        Logger::info('Instant update (' . $name . '): service #' . $serviceId . ' read, status ' . $status, ['service' => $serviceId]);

        return 'read ' . $name . ' for service #' . $serviceId . ': ' . $status;
    }

    protected static function api(): SSLTrustCenterApi
    {
        return SSLTrustCenterApi::forVendor(self::VENDOR, 'tls');
    }

    protected static function store(array $value): void
    {
        GeneralSettings::save(['webhooks' => $value]);
    }
}
