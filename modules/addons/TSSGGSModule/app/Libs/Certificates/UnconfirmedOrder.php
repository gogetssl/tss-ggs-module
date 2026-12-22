<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Libs\Gateway\GatewayException;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use TSSGGSModule\App\Libs\Logs\Logger;
use TSSGGSModule\App\Libs\Support\AdminText;
use TSSGGSModule\App\Libs\Support\ClientText;
use TSSGGSModule\App\Models\AcmeSubscription;
use TSSGGSModule\App\Models\AisSubscription;
use TSSGGSModule\App\Models\Request;
use WHMCS\Database\Capsule;

/**
 * Orders sent without an answer (M-30, DOC-4). When an order request ends without a readable answer (no connection,
 * timeout, 502 / 503 / 504 of a proxy, GEX-2 "vendor did not answer in time") the vendor may still have placed and
 * charged the order while the module saved nothing: a retry would buy it a second time.
 *
 * The request is then kept on the service (Requests row "unconfirmedOrder", encrypted) and every new order request for
 * that service is refused (guard). The status sync looks for the order (reconcile): it reads the vendor's changes of
 * the last minutes, and an order of the same category and product (and domain, when known) that no service holds is
 * that order. One match: a TLS order is linked to the service, any other order is shown to the administrator. No order
 * after WAIT seconds: the mark is removed, the client may order again. An administrator can remove the mark at once
 * (Clear Unconfirmed Order). Until the gateway has an idempotency key this is the best the module can do on its own.
 */
class UnconfirmedOrder
{
    const NAME = 'unconfirmedOrder';

    /**
     * Requests that buy something: [method, path pattern, kind]. "order" places a new order, which the status sync can
     * look for; "change" buys on an order that exists already (more SANs, a LEI renewal, another CodeGuard plan): only
     * the vendor panel tells whether it went through, so its mark is never removed on its own.
     */
    const BUYING = [
        ['POST', '~^/certificates/[a-z0-9-]+(/incomplete)?$~', 'order'],
        ['POST', '~^/(pci|lei|code-guard)$~', 'order'],
        ['POST', '~^/certificates/[a-z0-9-]+/\d+/add-san$~', 'change'],
        ['POST', '~^/lei/\d+/renew$~', 'change'],
        ['PUT', '~^/code-guard/\d+/product$~', 'change'],
    ];

    /** seconds after which an order that was not found is taken as not placed */
    const WAIT = 1800;

    /** the vendor's changes are read from this long before the request was recorded (seconds) */
    const BEFORE = 3600;

    /**
     * an order dated this much before the request is not it (seconds): loose on purpose, the gateway's order dates
     * were seen 2 hours off (sandbox 2026-12-04); the item ID (floor) is what tells the new orders apart
     */
    const DATE_SLACK = 43200;

    /** order details read per unconfirmed order and run */
    const MAX_DETAILS = 10;

    /** the request buys something */
    /**
     * What a new order's accepted answer lacks: '' when it names its item ID (items[0].id, which every product saves as
     * its order) and, for an invite order (/incomplete), the token that completes it. Purchases on an existing order
     * ("change") answer in their own way and are not checked.
     *
     * @param mixed $answer the decoded answer
     */
    public static function missingInAnswer(string $method, string $uri, $answer): string
    {
        if(self::kindOf($method, $uri) !== 'order')
        {
            return '';
        }
        $item = is_array($answer) && isset($answer['items'][0]) && is_array($answer['items'][0]) ? $answer['items'][0] : [];
        if((int)($item['id'] ?? 0) <= 0)
        {
            return "the order's item ID";
        }
        if(preg_match('~/incomplete$~', (string)strtok($uri, '?')) && trim((string)($item['token'] ?? '')) === '')
        {
            return "the order's token";
        }

        return '';
    }

    public static function isCreate(string $method, string $uri): bool
    {
        return self::kindOf($method, $uri) !== null;
    }

    /** @return string|null "order" / "change" (BUYING), null for a request that buys nothing */
    public static function kindOf(string $method, string $uri): ?string
    {
        $path = (string)strtok($uri, '?');
        foreach(self::BUYING as list($verb, $pattern, $kind))
        {
            if(strtoupper($method) === $verb && preg_match($pattern, $path) === 1)
            {
                return $kind;
            }
        }

        return null;
    }

    /**
     * The request ended without telling whether the order was placed: no answer at all, a proxy error page without
     * the gateway's own code, or GEX-2 (the vendor did not answer the gateway in time)
     */
    public static function isNoAnswer(\Throwable $e): bool
    {
        if(!$e instanceof GatewayException || $e instanceof UnconfirmedOrderException)
        {
            return false;
        }
        $http = $e->getHttpCode();
        if($http === 0 || $e->getGatewayCode() === 'GEX-2')
        {
            return true;
        }

        return in_array($http, [502, 503, 504], true) && $e->getGatewayCode() === '';
    }

    /** the unconfirmed order of a service: [id, at, vendor, sandbox, uri, category, payload, found], null when none */
    public static function pending(int $serviceId): ?array
    {
        if($serviceId <= 0)
        {
            return null;
        }
        $row = Request::where('serviceid', $serviceId)->where('name', self::NAME)->orderBy('id', 'desc')->first();
        if(!$row)
        {
            return null;
        }
        $data = json_decode((string)\decrypt((string)$row->request), true);
        $data = is_array($data) ? $data : [];

        // the time of the row is the time of the request
        return ['id' => (int)$row->id, 'serviceid' => $serviceId, 'at' => strtotime((string)$row->created_at) ?: time()] + $data + ['found' => []];
    }

    /**
     * Remembers an order request that got no answer, or whose answer did not name the order ($why says so)
     */
    public static function record(int $serviceId, string $vendor, bool $sandbox, string $uri, array $payload, string $method = 'POST', string $why = ''): void
    {
        if($serviceId <= 0)
        {
            return;
        }
        $path   = (string)strtok($uri, '?');
        $change = self::kindOf($method, $path) === 'change';
        preg_match('~^/certificates/([a-z0-9-]+)~', $path, $m);
        $data = [
            'vendor'   => strtolower($vendor),
            'sandbox'  => $sandbox,
            'uri'      => $path,
            'category' => $m[1] ?? ltrim($path, '/'),
            'payload'  => $payload,
            // the order of this request gets a higher item ID than every order of this vendor and category already linked;
            // the sandbox numbers on its own, far below the live orders an install may hold: no floor there
            'floor'    => $sandbox ? 0 : self::floorOf($vendor, $m[1] ?? ltrim($path, '/')),
            'found'    => [],
            // a purchase on an existing order: no new order to look for, the administrator checks it
            'manual'   => $change,
        ];
        Request::where('serviceid', $serviceId)->where('name', self::NAME)->delete();
        Request::insert([
            'serviceid'  => $serviceId,
            'name'       => self::NAME,
            'request'    => \encrypt(json_encode($data)),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $what = $why !== '' ? $why : 'got no answer from the vendor';
        self::event($serviceId, 'error', $change
            ? '[Order] The purchase request ' . $path . ' ' . $what . '. It may have gone through: check the order in the vendor panel, then clear the unconfirmed order. No new order is sent for this service until then.'
            : '[Order] The order request ' . $what . '. The order may have been placed: no new order is sent for this service until the status sync finds it (up to ' . (int)(self::WAIT / 60) . ' minutes) or an administrator clears the unconfirmed order.');
    }

    /** refuses a new order request while the previous one is unconfirmed */
    public static function guard(int $serviceId): void
    {
        if(self::pending($serviceId) === null)
        {
            return;
        }

        throw new UnconfirmedOrderException(self::clientMessage(), 0);
    }

    public static function clientMessage(): string
    {
        return ClientText::get('orderUnconfirmed', 'Your order was sent, but the certificate authority did not confirm it in time. It may have been placed: we are checking and will update this page. Please do not order again - if nothing changes within an hour, contact support.');
    }

    /** removes the mark (order found, not placed, or cleared by an administrator) */
    public static function clear(int $serviceId, string $why = ''): void
    {
        Request::where('serviceid', $serviceId)->where('name', self::NAME)->delete();
        if($why !== '')
        {
            self::event($serviceId, 'info', '[Order] ' . $why);
        }
    }

    /** text for the admin tab, '' when the service has no unconfirmed order */
    public static function adminLine(int $serviceId): string
    {
        $pending = self::pending($serviceId);
        if($pending === null)
        {
            return '';
        }
        $line = AdminText::get('unconfirmed_order_since', 'Order request without answer since :time: - new orders are blocked until the status sync finds the order or you clear it.', ['time' => date('Y-m-d H:i', (int)$pending['at'])]);
        if(!empty($pending['found']))
        {
            $line .= ' ' . AdminText::get('unconfirmed_order_found', 'Possible order item ID(s): :ids:', ['ids' => implode(', ', array_map('intval', (array)$pending['found']))]);
        }

        return $line;
    }

    /**
     * Status sync: looks for the order of every unconfirmed request; returns lines for the cron output
     * @param callable|null $apiFor fn(string $vendor, string $category): SSLTrustCenterApi (tests)
     */
    public static function reconcile(?callable $apiFor = null): array
    {
        $lines  = [];
        $apiFor = $apiFor ?: function($vendor, $category) {
            return SSLTrustCenterApi::forVendor($vendor, $category);
        };
        $serviceIds = Request::where('name', self::NAME)->pluck('serviceid')->all();
        foreach(array_unique(array_map('intval', $serviceIds)) as $serviceId)
        {
            \TSSGGSModule\App\Libs\Support\TraceId::nextItem();
            try
            {
                $lines[] = 'service #' . $serviceId . ': ' . self::reconcileOne($serviceId, $apiFor);
            }
            catch(\Throwable $e)
            {
                $lines[] = 'service #' . $serviceId . ': ' . $e->getMessage();
            }
        }

        return $lines;
    }

    protected static function reconcileOne(int $serviceId, callable $apiFor): string
    {
        $pending = self::pending($serviceId);
        if($pending === null)
        {
            return 'nothing to check';
        }
        if(!empty($pending['manual']))
        {
            return 'a purchase on an existing order, left to the administrator';
        }
        $api = $apiFor((string)$pending['vendor'], (string)$pending['category']);
        if($api->isSandbox() !== (bool)$pending['sandbox'])
        {
            return 'the vendor mode changed (sandbox / live), not checked';
        }

        $cut     = false;
        $matches = self::findMatches($api, $pending, $cut);
        if(count($matches) === 1)
        {
            return self::adopt($serviceId, $pending, $matches[0]);
        }
        if(count($matches) > 1)
        {
            $ids = array_map(function($m) { return (int)$m['id']; }, $matches);
            if($ids != (array)$pending['found'])
            {
                self::saveFound($pending, $ids);
                self::event($serviceId, 'error', '[Order] Several orders match the unconfirmed order request (item IDs ' . implode(', ', $ids) . '): check them in the vendor panel, link the right one and clear the unconfirmed order.');
            }

            return 'several matches: ' . implode(', ', $ids);
        }
        // only when every candidate was read: a busy account may hold the order beyond the MAX_DETAILS read this run
        if(time() - (int)$pending['at'] >= self::WAIT && !$cut)
        {
            self::clear($serviceId, 'No order was found for the unconfirmed order request within ' . (int)(self::WAIT / 60) . ' minutes: it was not placed, a new order may be sent.');

            return 'no order found, mark removed';
        }

        return 'no order found yet';
    }

    /** orders of the vendor's recent changes that fit the request and no service holds */
    /** @param bool $cut set to true when candidates were left unread (MAX_DETAILS) */
    public static function findMatches(SSLTrustCenterApi $api, array $pending, bool &$cut = false): array
    {
        $at       = (int)$pending['at'];
        $updates  = (array)$api->ordersUpdate($at - self::BEFORE);
        $category = (string)$pending['category'];
        $known    = self::knownIds();
        $matches  = [];
        $read     = 0;
        foreach($updates as $update)
        {
            $id = (int)($update['id'] ?? 0);
            if($id <= (int)($pending['floor'] ?? 0) || isset($known[$id]) || (isset($update['category']) && (string)$update['category'] !== $category))
            {
                continue;
            }
            if($read++ >= self::MAX_DETAILS)
            {
                $cut = true;
                break;
            }
            $details = (array)$api->getCertificateDetails($category, $id);
            if(self::fits($pending, $details))
            {
                $matches[] = ['id' => $id, 'details' => $details];
            }
        }

        return $matches;
    }

    /** the order details fit the request: same product, not dated long before it (DATE_SLACK), same domain if known */
    public static function fits(array $pending, array $details): bool
    {
        $payload = (array)($pending['payload'] ?? []);
        $item    = (array)($details['items'][0] ?? []);
        $want    = (string)($payload['product']['id'] ?? ($payload['product_id'] ?? ''));
        $have    = (string)($item['product_id'] ?? ($item['product']['id'] ?? ''));
        if($want === '' || $have === '' || strcasecmp($want, $have) !== 0)
        {
            return false;
        }
        $date = strtotime((string)($details['order']['date'] ?? ($item['date'] ?? '')));
        if($date && $date < (int)$pending['at'] - self::DATE_SLACK)
        {
            return false;
        }
        $domain = self::domainOf($payload);
        $theirs = self::domainOf($item);
        if($domain !== '' && $theirs !== '' && $domain !== $theirs)
        {
            return false;
        }

        return true;
    }

    protected static function domainOf(array $data): string
    {
        // the request: common_name {name}; the order details: domains[] (first = common name), or domain
        $name = $data['common_name'] ?? ($data['domain'] ?? ($data['domains'][0]['name'] ?? ''));
        if(is_array($name))
        {
            $name = $name['name'] ?? '';
        }

        return strtolower(trim((string)$name));
    }

    /**
     * The highest item ID of this vendor's orders of the category linked to this module's services. Each vendor numbers
     * its items on its own, and GoGetSSL's subscriptions (ACME, AIS) are linked by numbers of another, higher series: a
     * higher ID that is not of this kind would put every new order below the floor, and the order would never be found.
     */
    protected static function floorOf(string $vendor, string $category): int
    {
        return (int)Capsule::table('tblsslorders')
            ->join('tblhosting', 'tblhosting.id', '=', 'tblsslorders.serviceid')
            ->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->where('tblproducts.servertype', 'TSSGGSModule')
            ->whereRaw('UPPER(tblproducts.configoption1) = ?', [strtoupper($vendor)])
            // a product saved without a category is a TLS product
            ->whereIn('tblproducts.configoption9', $category === 'tls' ? ['tls', ''] : [$category])
            ->where('tblsslorders.remoteid', '!=', '')
            ->max(Capsule::raw('CAST(tblsslorders.remoteid AS UNSIGNED)'));
    }

    /** item IDs already linked to a service */
    public static function knownIds(): array
    {
        $ids = Capsule::table('tblsslorders')->where('remoteid', '!=', '')->pluck('remoteid')->all();
        foreach([[AcmeSubscription::class, 'acme_id'], [AisSubscription::class, 'ais_item_id']] as $table)
        {
            try
            {
                $ids = array_merge($ids, $table[0]::query()->pluck($table[1])->all());
            }
            catch(\Throwable $e)
            {
            }
        }

        return array_fill_keys(array_map('intval', $ids), true);
    }

    /** one order found: a TLS order is linked to the service, any other is shown to the administrator */
    protected static function adopt(int $serviceId, array $pending, array $match): string
    {
        $itemId = (int)$match['id'];
        if((string)$pending['category'] !== 'tls' || strpos((string)$pending['uri'], '/incomplete') !== false)
        {
            if((array)$pending['found'] != [$itemId])
            {
                self::saveFound($pending, [$itemId]);
                self::event($serviceId, 'error', '[Order] The unconfirmed order request was placed: item ID ' . $itemId . '. Link it to this service, then clear the unconfirmed order.');
            }

            return 'found ' . $itemId . ', left to the administrator';
        }

        // a service that ended meanwhile (its cancel found no order to cancel), or one an administrator linked to another
        // order: the found order is not linked, the administrator decides (cancel it in the vendor panel, or link it)
        $serviceStatus = (string)Capsule::table('tblhosting')->where('id', $serviceId)->value('domainstatus');
        $linked        = trim((string)Capsule::table('tblsslorders')->where('serviceid', $serviceId)->value('remoteid'));
        // a renewal on the same service replaces the order it renews
        $renews        = (string)(((array)$pending['payload'])['renewal']['prior_certificate_id'] ?? '');
        if($linked !== '' && $linked === $renews)
        {
            $linked = '';
        }
        if(!in_array($serviceStatus, ['Active', 'Suspended'], true) || ($linked !== '' && $linked !== (string)$itemId))
        {
            if((array)$pending['found'] != [$itemId])
            {
                self::saveFound($pending, [$itemId]);
                self::event($serviceId, 'error', '[Order] The unconfirmed order request was placed: item ID ' . $itemId . ', but '
                    . ($linked !== '' && $linked !== (string)$itemId ? 'the service holds item ID ' . $linked . ' now' : 'the service is ' . ($serviceStatus ?: 'gone'))
                    . '. Cancel the order in the vendor panel or link it, then clear the unconfirmed order.');
            }

            return 'found ' . $itemId . ', service ' . ($serviceStatus ?: 'gone') . ', left to the administrator';
        }

        $details = (array)$match['details'];
        $payload = (array)$pending['payload'];
        $status  = (string)($details['order']['status'] ?? '');
        $renewal = !empty($payload['renewal']);
        if($renewal)
        {
            // WHMCS holds this renewal as failed: repeated, it would order again. The order it renews is on this service, or
            // on another one of the same client and product when the renewal has a service of its own
            $own     = Capsule::table('tblhosting')->where('id', $serviceId)->first(['userid', 'packageid']);
            $renewed = (int)Capsule::table('tblsslorders')->join('tblhosting', 'tblhosting.id', '=', 'tblsslorders.serviceid')
                ->where('tblhosting.userid', $own->userid)->where('tblhosting.packageid', $own->packageid)
                ->where('tblsslorders.remoteid', $renews)->value('tblsslorders.serviceid');
            \TSSGGSModule\App\Libs\Billing\RenewalGuard::remember($renewed ?: $serviceId, $serviceId);
        }
        // linked like a submitted configuration: the status sync follows it from now on (it reads only submitted orders)
        Capsule::table('tblsslorders')->where('serviceid', $serviceId)->update([
            'remoteid'       => (string)$itemId,
            'status'         => 'Configuration Submitted',
            'completiondate' => date('Y-m-d H:i:s'),
        ]);
        if(($domain = self::domainOf($payload)) !== '')
        {
            Capsule::table('tblhosting')->where('id', $serviceId)->update(['domain' => $domain]);
        }
        Request::insert([
            'serviceid'  => $serviceId,
            'name'       => $renewal ? 'renewOrder' : 'addOrder',
            'request'    => \encrypt(json_encode($payload)),
            'status'     => $status,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Request::updateOrInsert(['serviceid' => $serviceId, 'name' => 'certificate'], [
            'request'    => \encrypt(json_encode(['orderData' => $details, 'orderFiles' => []])),
            'status'     => $status,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        self::clear($serviceId, 'The order of the unconfirmed order request was found and linked to this service: item ID ' . $itemId . ' (order #' . (int)($details['order']['id'] ?? 0) . '). Check its invoice and price in the order list.');

        return 'linked ' . $itemId;
    }

    protected static function saveFound(array $pending, array $ids): void
    {
        $data          = $pending;
        $data['found'] = array_values($ids);
        unset($data['id'], $data['serviceid'], $data['at']);
        Request::where('id', (int)$pending['id'])->update(['request' => \encrypt(json_encode($data)), 'updated_at' => date('Y-m-d H:i:s')]);
    }

    protected static function event(int $serviceId, string $level, string $message): void
    {
        try
        {
            CertificateService::event($serviceId, $level, $message);
        }
        catch(\Throwable $e)
        {
            Logger::error($message, ['service' => $serviceId]);
        }
    }
}
