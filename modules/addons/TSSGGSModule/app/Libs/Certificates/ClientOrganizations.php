<?php

namespace TSSGGSModule\App\Libs\Certificates;

use TSSGGSModule\App\Libs\Gateway\GatewayException;
use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use TSSGGSModule\App\Libs\Support\ClientText;
use TSSGGSModule\App\Models\Organization;
use TSSGGSModule\App\Models\RemoteProduct;
use WHMCS\Database\Capsule;

/**
 * The OV / EV organisations of each WHMCS client (M-08). A client enters an organisation once (on the SSL
 * configuration form or on "My organisations") and picks it again on the next OV / EV order; every client has a list
 * of its own and never sees another client's organisations - every lookup goes through the client ID.
 *
 * How an order carries the organisation:
 * - TheSSLStore DigiCert products: the organisation is created at DigiCert once (POST /organizations, asking only for
 *   the validation the product needs - DigiCert validates every type asked for) and the order sends its ID
 *   (contacts.organization.id). Sandbox and live organisations are different ones: remote_sandbox tells which.
 * - GoGetSSL and the other TheSSLStore brands: the gateway has no organisations there (GEX-1), the stored details go
 *   with each order as before.
 *
 * Organisations of the legacy TheSSLStore module (mod_sslstore_org_data: user, DigiCert org ID, name) are taken over
 * the first time the client's list is read; their details are read from the gateway.
 */
class ClientOrganizations
{
    /** seconds an organisation's status is kept before it is read again */
    const MAX_AGE = 600;

    const FIELDS         = ['name', 'assumed_name', 'division', 'duns', 'address_line_1', 'address_line_2', 'city', 'region', 'postal_code', 'country', 'phone'];
    const CONTACT_FIELDS = ['first_name', 'last_name', 'email', 'title', 'phone'];

    /** countries where DigiCert needs the region and the postal code */
    const REGION_REQUIRED = ['US', 'CA'];

    const LEGACY_TABLE = 'mod_sslstore_org_data';

    /** the client's organisations, by name (the legacy module's are taken over first) */
    public static function forClient(int $clientId): array
    {
        if($clientId <= 0)
        {
            return [];
        }
        try
        {
            self::importLegacy($clientId);
        }
        catch(\Throwable $e)
        {
            // the list works without them
        }

        return Organization::where('client_id', $clientId)->where('hidden', false)->orderBy('name')->get()->all();
    }

    /** one organisation of this client, null when it does not exist or belongs to someone else */
    public static function find(int $clientId, int $id): ?Organization
    {
        if($clientId <= 0 || $id <= 0)
        {
            return null;
        }

        return Organization::where('client_id', $clientId)->where('hidden', false)->where('id', $id)->first();
    }

    /**
     * Adds an organisation to the client's list, or changes one that is not at DigiCert yet.
     *
     * @throws \InvalidArgumentException with the text for the client
     */
    public static function save(int $clientId, array $fields, array $contact = [], int $id = 0): Organization
    {
        if($clientId <= 0)
        {
            throw new \InvalidArgumentException(ClientText::get('orgNotFound', 'The organization was not found.'));
        }
        $fields  = self::clean($fields);
        $contact = self::cleanContact($contact);
        $errors  = self::errors($fields, $contact, false);
        if($errors)
        {
            throw new \InvalidArgumentException(reset($errors));
        }

        $organization = $id > 0 ? self::find($clientId, $id) : new Organization();
        if(!$organization)
        {
            throw new \InvalidArgumentException(ClientText::get('orgNotFound', 'The organization was not found.'));
        }
        if($organization->exists && (int)$organization->remote_id > 0)
        {
            throw new \InvalidArgumentException(ClientText::get('orgLocked', 'This organization was submitted to the certificate authority and cannot be changed. Add a new one instead.'));
        }
        $same = Organization::where('client_id', $clientId)->where('hidden', false)->whereRaw('LOWER(name) = ?', [mb_strtolower($fields['name'])]);
        if($organization->exists)
        {
            $same->where('id', '<>', (int)$organization->id);
        }
        if($same->exists())
        {
            throw new \InvalidArgumentException(ClientText::get('orgDuplicate', 'You already have an organization with this name.'));
        }

        $organization->fill($fields);
        $organization->client_id = $clientId;
        if(array_filter($contact, 'strlen'))
        {
            $organization->contact = $contact;
        }
        if(!$organization->exists)
        {
            $organization->source = 'client';
        }
        $organization->save();

        return $organization;
    }

    /**
     * Admin: adds an organisation that exists at DigiCert (TheSSLStore, current mode) to a client's list - e.g. one
     * created for the client before, whose name a new organisation can no longer take (TSS-9009). Its details and
     * validations are read from the gateway; it must exist there.
     *
     * @throws \InvalidArgumentException with the text for the admin
     */
    public static function link(int $clientId, int $remoteId): Organization
    {
        $credentials = SSLTrustCenterApi::credentialsOf('tss');
        if($credentials === null)
        {
            throw new \InvalidArgumentException(\TSSGGSModule\App\Kernel\Lang::text('admin.organizations.noTss'));
        }
        if($clientId <= 0 || !Capsule::table('tblclients')->where('id', $clientId)->exists())
        {
            throw new \InvalidArgumentException(\TSSGGSModule\App\Kernel\Lang::text('admin.organizations.noClient'));
        }
        if($remoteId <= 0)
        {
            throw new \InvalidArgumentException(\TSSGGSModule\App\Kernel\Lang::text('admin.organizations.idRequired'));
        }
        $sandbox = (bool)$credentials[2];
        $known   = Organization::where('client_id', $clientId)->where('remote_id', $remoteId)->where('remote_sandbox', $sandbox)->first();
        if($known && !$known->hidden)
        {
            throw new \InvalidArgumentException(\TSSGGSModule\App\Kernel\Lang::text('admin.organizations.alreadyLinked', ['id' => $remoteId]));
        }

        try
        {
            $answer = SSLTrustCenterApi::forVendor('tss', 'tls')->getOrganization($remoteId);
        }
        catch(\Throwable $e)
        {
            throw new \InvalidArgumentException(\TSSGGSModule\App\Kernel\Lang::text('admin.organizations.notAtDigicert', ['id' => $remoteId, 'error' => $e->getMessage()]));
        }

        // removed from the list before: the same row is shown again
        $organization = $known ?: new Organization();
        $organization->hidden = false;
        $organization->fill(self::clean(array_merge(['country' => ''], self::fromDetails($answer))));
        if(trim((string)$organization->name) === '')
        {
            $organization->name = '#' . $remoteId;
        }
        $organization->client_id      = $clientId;
        $organization->remote_id      = $remoteId;
        $organization->remote_sandbox = $sandbox;
        $organization->status         = (string)($answer['status'] ?? '');
        $organization->validations    = array_values(array_filter((array)($answer['validations'] ?? []), 'is_array'));
        $organization->checked_at     = time();
        $organization->source         = 'admin';
        $organization->save();

        return $organization;
    }

    /** the other clients that have the same DigiCert organisation in their list */
    public static function alsoLinkedTo(Organization $organization): array
    {
        if((int)$organization->remote_id <= 0)
        {
            return [];
        }

        return array_map('intval', Organization::where('remote_id', (int)$organization->remote_id)->where('remote_sandbox', (bool)$organization->remote_sandbox)->where('hidden', false)
            ->where('client_id', '<>', (int)$organization->client_id)->pluck('client_id')->all());
    }

    /**
     * Removes an organisation from the client's list (DigiCert keeps it). One that exists at DigiCert is kept hidden:
     * the legacy takeover must not bring it back, and an admin can link it again.
     */
    public static function delete(int $clientId, int $id): bool
    {
        $organization = self::find($clientId, $id);
        if($organization === null)
        {
            return false;
        }
        if((int)$organization->remote_id > 0)
        {
            $organization->hidden = true;

            return $organization->save();
        }

        return (bool)$organization->delete();
    }

    /** true for a product whose order takes the organisation's ID: TheSSLStore DigiCert, OV or EV */
    public static function usesRemote(string $provider, string $productId): bool
    {
        if(strtoupper($provider) !== 'TSS' || $productId === '')
        {
            return false;
        }
        $remote = RemoteProduct::where('vendor', 'TSS')->where('remoteId', $productId)->first();

        return $remote !== null && self::usesRemoteFor((array)$remote->rawData, (string)$remote->validation);
    }

    /** the catalogue entry of a TheSSLStore product: DigiCert and OV / EV */
    public static function usesRemoteFor(array $raw, string $validation): bool
    {
        return strtoupper((string)($raw['vendor'] ?? '')) === 'DIGICERT' && in_array(strtoupper($validation), ['OV', 'EV'], true);
    }

    /**
     * contacts.organization of an order: the DigiCert organisation's ID (created now when the organisation is not
     * at DigiCert in this mode yet), otherwise its details
     *
     * @param array $contact the order's administrator (first_name, last_name, email, title, phone): the organisation's
     *                       contact at DigiCert when the organisation has none of its own
     */
    public static function forOrder(Organization $organization, string $provider, string $productId, string $validation, array $contact): array
    {
        if(!self::usesRemote($provider, $productId))
        {
            return self::inlinePayload($organization->toArray());
        }

        return ['id' => self::ensureRemote($organization, $contact, strtoupper($validation))];
    }

    /** the organisation's DigiCert ID in the current mode, created with the validation the order needs */
    protected static function ensureRemote(Organization $organization, array $contact, string $type): int
    {
        $credentials = SSLTrustCenterApi::credentialsOf('tss');
        $sandbox     = (bool)($credentials[2] ?? false);
        if((int)$organization->remote_id > 0 && (bool)$organization->remote_sandbox === $sandbox)
        {
            return (int)$organization->remote_id;
        }

        $stored  = self::cleanContact((array)$organization->contact);
        $contact = count(array_filter($stored, 'strlen')) === count(self::CONTACT_FIELDS) ? $stored : self::cleanContact($contact);
        $errors  = self::errors(self::clean($organization->toArray()), $contact, true);
        if($errors)
        {
            throw new \InvalidArgumentException(reset($errors));
        }

        try
        {
            $answer = SSLTrustCenterApi::forVendor('tss', 'tls')->createOrganization(self::createPayload($organization->toArray(), $contact, 'tls', $type));
        }
        catch(GatewayException $e)
        {
            if($e->getGatewayCode() === 'TSS-9009')
            {
                throw new \InvalidArgumentException(ClientText::get('orgNameTaken', 'The certificate authority already has an organization with this name. Contact support to have it added to your list.'));
            }
            throw $e;
        }
        $remoteId = (int)($answer['id'] ?? 0);
        if($remoteId <= 0)
        {
            throw new \RuntimeException(ClientText::get('orgNotCreated', 'The organization could not be created. Please try again.'));
        }

        $organization->remote_id      = $remoteId;
        $organization->remote_sandbox = $sandbox;
        $organization->contact        = $contact;
        $organization->status         = 'pending';
        $organization->validations    = array_map(function($validation) {
            return ['category' => (string)($validation['category'] ?? ''), 'type' => (string)($validation['type'] ?? ''), 'status' => 'pending', 'begin' => null, 'end' => null];
        }, array_values(array_filter((array)($answer['validations'] ?? []), 'is_array')));
        $organization->checked_at     = time();
        $organization->save();

        return $remoteId;
    }

    /**
     * Status and validations from the gateway (TheSSLStore organisations of the current mode only), at most every
     * MAX_AGE seconds unless forced; legacy organisations also get their address. A failed read keeps the copy.
     */
    public static function refresh(Organization $organization, bool $force = false): Organization
    {
        if((int)$organization->remote_id <= 0 || (!$force && time() - (int)$organization->checked_at < self::MAX_AGE))
        {
            return $organization;
        }
        $credentials = SSLTrustCenterApi::credentialsOf('tss');
        if($credentials === null || (bool)$credentials[2] !== (bool)$organization->remote_sandbox)
        {
            return $organization;
        }
        try
        {
            $answer = SSLTrustCenterApi::forVendor('tss', 'tls')->getOrganization((int)$organization->remote_id);
        }
        catch(\Throwable $e)
        {
            return $organization;
        }

        foreach(self::fromDetails($answer) as $field => $value)
        {
            // details the client entered stay; the legacy ones (name only) are completed
            if($value !== '' && ((string)$organization->{$field} === '' || $organization->source === 'legacy'))
            {
                $organization->{$field} = $value;
            }
        }
        $organization->status      = (string)($answer['status'] ?? '');
        $organization->validations = array_values(array_filter((array)($answer['validations'] ?? []), 'is_array'));
        $organization->checked_at  = time();
        $organization->save();

        return $organization;
    }

    /** takes over the legacy TheSSLStore module's organisations of the client (once each) */
    public static function importLegacy(int $clientId): int
    {
        // the legacy organisations are DigiCert organisations of TheSSLStore: of no use without its credentials
        if(SSLTrustCenterApi::credentialsOf('tss') === null || !Capsule::schema()->hasTable(self::LEGACY_TABLE))
        {
            return 0;
        }
        $added = 0;
        foreach(Capsule::table(self::LEGACY_TABLE)->where('user_id', $clientId)->get() as $row)
        {
            $data = self::legacyRow((array)$row);
            if($data === null)
            {
                continue;
            }
            $known = Organization::where('client_id', $clientId)->where('remote_id', $data['remote_id'])->where('remote_sandbox', $data['remote_sandbox'])->exists();
            if($known)
            {
                continue;
            }
            $organization = new Organization();
            $organization->fill($data);
            $organization->client_id = $clientId;
            $organization->save();
            $added++;
        }

        return $added;
    }

    /** a row of mod_sslstore_org_data as an organisation (null: no DigiCert ID) */
    public static function legacyRow(array $row): ?array
    {
        $remoteId = (int)($row['org_id'] ?? 0);
        if($remoteId <= 0)
        {
            return null;
        }
        $name = trim((string)($row['org_name'] ?? ''));

        return [
            'name'           => $name !== '' ? $name : '#' . $remoteId,
            'remote_id'      => $remoteId,
            'remote_sandbox' => strtolower((string)($row['is_sandbox'] ?? 'n')) === 'y',
            'source'         => 'legacy',
            'checked_at'     => 0,
        ];
    }

    /** the organisation's fields from a form or a stored row: trimmed, country upper case, phone without spaces */
    public static function clean(array $input): array
    {
        $fields = [];
        foreach(self::FIELDS as $field)
        {
            $fields[$field] = trim((string)($input[$field] ?? ''));
        }
        $fields['country'] = strtoupper($fields['country']);
        $fields['phone']   = self::phone($fields['phone']);
        $fields['duns']    = preg_replace('/\D/', '', $fields['duns']);

        return $fields;
    }

    public static function cleanContact(array $input): array
    {
        $contact = [];
        foreach(self::CONTACT_FIELDS as $field)
        {
            $contact[$field] = trim((string)($input[$field] ?? ''));
        }
        $contact['phone'] = self::phone($contact['phone']);

        return $contact;
    }

    /**
     * What is missing or wrong, field => text for the client (empty: fine). $forCertificateAuthority: the contact is
     * needed too (DigiCert asks for the organisation's contact with its job title).
     */
    public static function errors(array $fields, array $contact, bool $forCertificateAuthority): array
    {
        $errors = [];
        foreach(['name', 'address_line_1', 'city', 'country', 'phone'] as $field)
        {
            if($fields[$field] === '')
            {
                $errors[$field] = ClientText::get('orgFieldsRequired', 'Please fill in the organization name, address, city, country and phone.');
            }
        }
        if($fields['country'] !== '' && !preg_match('/^[A-Z]{2}$/', $fields['country']))
        {
            $errors['country'] = ClientText::get('orgCountryInvalid', 'Please choose the country of the organization.');
        }
        if(in_array($fields['country'], self::REGION_REQUIRED, true) && ($fields['region'] === '' || $fields['postal_code'] === ''))
        {
            $errors['region'] = ClientText::get('orgRegionRequired', 'The state and the postal code are required for organizations in the US and Canada.');
        }
        if($fields['duns'] !== '' && strlen($fields['duns']) !== 9)
        {
            $errors['duns'] = ClientText::get('orgDunsInvalid', 'The DUNS number has 9 digits.');
        }
        if(mb_strlen($fields['division']) > 64)
        {
            $errors['division'] = ClientText::get('orgDivisionTooLong', 'The division can be up to 64 characters long.');
        }
        if(mb_strlen($fields['phone']) > 32)
        {
            $errors['phone'] = ClientText::get('orgPhoneTooLong', 'The phone number can be up to 32 characters long.');
        }
        if($forCertificateAuthority)
        {
            foreach(self::CONTACT_FIELDS as $field)
            {
                if(($contact[$field] ?? '') === '')
                {
                    $errors['contact_' . $field] = ClientText::get('orgContactRequired', 'The certificate authority needs the organization contact: first name, last name, e-mail, phone and job title.');
                }
            }
        }

        return $errors;
    }

    /** POST /organizations: the organisation, its contact and the one validation the order needs */
    public static function createPayload(array $organization, array $contact, string $category, string $type): array
    {
        $fields  = self::clean($organization);
        $payload = array_filter($fields, 'strlen');
        $payload['contact']     = array_filter(self::cleanContact($contact), 'strlen');
        $payload['validations'] = [['category' => $category, 'type' => strtoupper($type) === 'EV' && $category !== 'ds' ? 'EV' : 'OV']];

        return $payload;
    }

    /** contacts.organization of an order that carries the details (GoGetSSL, TheSSLStore brands other than DigiCert) */
    public static function inlinePayload(array $organization): array
    {
        $fields = self::clean($organization);

        return [
            'name'           => $fields['name'],
            'address_line_1' => $fields['address_line_1'],
            'address_line_2' => $fields['address_line_2'],
            'city'           => $fields['city'],
            'region'         => $fields['region'],
            'country'        => $fields['country'],
            'postal_code'    => $fields['postal_code'],
            'phone'          => $fields['phone'],
        ];
    }

    /** GET /organizations/{id} as organisation fields (the answer has no city) */
    public static function fromDetails(array $answer): array
    {
        $fields = [];
        foreach(['name', 'address_line_1', 'address_line_2', 'region', 'country', 'postal_code', 'phone'] as $field)
        {
            $fields[$field] = trim((string)($answer[$field] ?? ''));
        }
        $fields['country'] = strtoupper($fields['country']);

        return $fields;
    }

    /** true when the organisation is validated (or being validated) for a certificate type, e.g. tls / EV */
    public static function covers(array $validations, string $category, string $type): bool
    {
        foreach($validations as $validation)
        {
            if(strtolower((string)($validation['category'] ?? '')) === strtolower($category) && strtoupper((string)($validation['type'] ?? '')) === strtoupper($type))
            {
                return true;
            }
        }

        return false;
    }

    /** the validations as the pages show them: "OV SSL/TLS: validated (until 2027-12-01)" */
    public static function validationSummary(array $validations): array
    {
        $lines = [];
        foreach($validations as $validation)
        {
            $end     = (string)($validation['end'] ?? '');
            $lines[] = [
                'label'  => strtoupper((string)($validation['type'] ?? '')) . ' ' . self::categoryLabel((string)($validation['category'] ?? '')),
                'status' => strtolower((string)($validation['status'] ?? '')),
                'until'  => $end !== '' ? substr($end, 0, 10) : '',
            ];
        }

        return $lines;
    }

    protected static function categoryLabel(string $category): string
    {
        switch(strtolower($category))
        {
            case 'cs':
                return 'Code Signing';
            case 'ds':
                return 'Document Signing';
            default:
                return 'SSL/TLS';
        }
    }

    protected static function phone(string $phone): string
    {
        return str_replace([' ', '-', '(', ')', '.'], '', trim($phone));
    }
}
