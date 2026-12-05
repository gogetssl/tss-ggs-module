<?php

namespace Tests\Unit\Certificates;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Certificates\ClientOrganizations;

/** M-08: the OV / EV organisations of each client - field rules, what an order and POST /organizations carry */
class ClientOrganizationsTest extends TestCase
{
    private function organization(array $change = []): array
    {
        return $change + [
            'name' => ' Example SIA ', 'assumed_name' => '', 'division' => '', 'duns' => '', 'address_line_1' => 'Brivibas iela 1',
            'address_line_2' => '', 'city' => 'Riga', 'region' => '', 'postal_code' => 'LV-1010', 'country' => 'lv', 'phone' => '+371 2000-0000',
        ];
    }

    private function contact(array $change = []): array
    {
        return $change + ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@domain.tld', 'title' => 'CTO', 'phone' => '+371 2000 0001'];
    }

    public function testCleanTrimsUpperCasesTheCountryAndStripsThePhone(): void
    {
        $fields = ClientOrganizations::clean($this->organization(['duns' => '12-345-6789']));
        $this->assertSame('Example SIA', $fields['name']);
        $this->assertSame('LV', $fields['country']);
        $this->assertSame('+37120000000', $fields['phone']);
        $this->assertSame('123456789', $fields['duns']);
        $this->assertSame(ClientOrganizations::FIELDS, array_keys($fields));
    }

    public function testRequiredFields(): void
    {
        $this->assertSame([], ClientOrganizations::errors(ClientOrganizations::clean($this->organization()), [], false));

        $errors = ClientOrganizations::errors(ClientOrganizations::clean($this->organization(['name' => '', 'city' => ''])), [], false);
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('city', $errors);
    }

    public function testUsAndCanadaNeedRegionAndPostalCode(): void
    {
        $errors = ClientOrganizations::errors(ClientOrganizations::clean($this->organization(['country' => 'US', 'postal_code' => ''])), [], false);
        $this->assertArrayHasKey('region', $errors);

        $fine = ClientOrganizations::errors(ClientOrganizations::clean($this->organization(['country' => 'CA', 'region' => 'ON', 'postal_code' => 'M5V 2T6'])), [], false);
        $this->assertSame([], $fine);
    }

    public function testDunsDivisionAndCountryChecks(): void
    {
        $errors = ClientOrganizations::errors(ClientOrganizations::clean($this->organization(['duns' => '1234', 'division' => str_repeat('d', 65), 'country' => 'Latvia'])), [], false);
        $this->assertArrayHasKey('duns', $errors);
        $this->assertArrayHasKey('division', $errors);
        $this->assertArrayHasKey('country', $errors);
    }

    public function testTheCertificateAuthorityNeedsTheWholeContact(): void
    {
        $fields = ClientOrganizations::clean($this->organization());
        $this->assertSame([], ClientOrganizations::errors($fields, ClientOrganizations::cleanContact($this->contact()), true));
        // the job title is what the order form used to leave optional
        $this->assertArrayHasKey('contact_title', ClientOrganizations::errors($fields, ClientOrganizations::cleanContact($this->contact(['title' => ''])), true));
        // the contact is not needed while the organisation is only kept in WHMCS
        $this->assertSame([], ClientOrganizations::errors($fields, [], false));
    }

    public function testCreatePayloadAsksOnlyForTheOrderedValidation(): void
    {
        $payload = ClientOrganizations::createPayload($this->organization(), $this->contact(), 'tls', 'ev');
        $this->assertSame([['category' => 'tls', 'type' => 'EV']], $payload['validations']);
        $this->assertSame('Example SIA', $payload['name']);
        $this->assertSame('LV', $payload['country']);
        $this->assertArrayNotHasKey('assumed_name', $payload);   // empty optional fields are left out
        $this->assertSame('CTO', $payload['contact']['title']);
        $this->assertSame('+37120000001', $payload['contact']['phone']);

        // document signing has no EV
        $this->assertSame('OV', ClientOrganizations::createPayload($this->organization(), $this->contact(), 'ds', 'EV')['validations'][0]['type']);
    }

    public function testInlinePayloadIsTheOrderOrganization(): void
    {
        $this->assertSame([
            'name' => 'Example SIA', 'address_line_1' => 'Brivibas iela 1', 'address_line_2' => '', 'city' => 'Riga', 'region' => '',
            'country' => 'LV', 'postal_code' => 'LV-1010', 'phone' => '+37120000000',
        ], ClientOrganizations::inlinePayload($this->organization()));
    }

    public function testOnlyTheSslStoreDigiCertOvEvTakesTheOrganizationId(): void
    {
        $this->assertTrue(ClientOrganizations::usesRemoteFor(['vendor' => 'DigiCert'], 'OV'));
        $this->assertTrue(ClientOrganizations::usesRemoteFor(['vendor' => 'DIGICERT'], 'ev'));
        $this->assertFalse(ClientOrganizations::usesRemoteFor(['vendor' => 'DigiCert'], 'DV'));
        $this->assertFalse(ClientOrganizations::usesRemoteFor(['vendor' => 'Sectigo'], 'OV'));
        $this->assertFalse(ClientOrganizations::usesRemote('GGS', 'any'));
    }

    public function testLegacyRows(): void
    {
        $this->assertSame([
            'name' => 'Example SIA', 'remote_id' => 302577, 'remote_sandbox' => true, 'source' => 'legacy', 'checked_at' => 0,
        ], ClientOrganizations::legacyRow(['user_id' => 7, 'org_id' => '302577', 'org_name' => 'Example SIA', 'is_sandbox' => 'y']));
        $this->assertSame('#5', ClientOrganizations::legacyRow(['org_id' => 5, 'org_name' => '', 'is_sandbox' => 'n'])['name']);
        $this->assertFalse(ClientOrganizations::legacyRow(['org_id' => 5, 'is_sandbox' => 'n'])['remote_sandbox']);
        $this->assertNull(ClientOrganizations::legacyRow(['org_id' => 0, 'org_name' => 'x']));
    }

    public function testValidations(): void
    {
        $validations = [
            ['category' => 'tls', 'type' => 'OV', 'status' => 'validated', 'begin' => '2026-12-01T00:00:00Z', 'end' => '2027-12-01T00:00:00Z'],
            ['category' => 'cs', 'type' => 'EV', 'status' => 'Pending', 'begin' => null, 'end' => null],
        ];
        $this->assertTrue(ClientOrganizations::covers($validations, 'TLS', 'ov'));
        $this->assertFalse(ClientOrganizations::covers($validations, 'tls', 'EV'));

        $this->assertSame([
            ['label' => 'OV SSL/TLS', 'status' => 'validated', 'until' => '2027-12-01'],
            ['label' => 'EV Code Signing', 'status' => 'pending', 'until' => ''],
        ], ClientOrganizations::validationSummary($validations));
    }

    public function testDetailsAnswerAsFields(): void
    {
        $fields = ClientOrganizations::fromDetails(['status' => 'active', 'name' => 'Example SIA', 'address_line_1' => 'Brivibas iela 1', 'address_line_2' => null, 'country' => 'lv', 'phone' => '+37120000000']);
        $this->assertSame('LV', $fields['country']);
        $this->assertSame('', $fields['address_line_2']);
        $this->assertArrayNotHasKey('city', $fields);
    }
}
