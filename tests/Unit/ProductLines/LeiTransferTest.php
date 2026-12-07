<?php

namespace Tests\Unit\ProductLines;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\ProductLines\LeiService;

/** reaches the protected item / details readers */
class LeiServiceProbe extends LeiService
{
    public static function details(array $stored, array $response): array
    {
        return static::applyDetails($stored, $response);
    }
}

/** M-27: transfer of an existing LEI, and the LEI item shaped like a certificate item (gateway 2026-12-07) */
class LeiTransferTest extends TestCase
{
    public function testLeiNumberChecksum(): void
    {
        $this->assertSame('529900T8BM49AURSDO55', LeiService::leiNumber('529900T8BM49AURSDO55'));
        $this->assertSame('5493001KJTIIGC8Y1R12', LeiService::leiNumber(' 5493001kjtiigc8y1r12 '));
        $this->assertSame('984500Y98A72HFEF4B43', LeiService::leiNumber('9845 00Y9 8A72 HFEF 4B43'));
        $this->assertNull(LeiService::leiNumber('529900T8BM49AURSDO56'), 'wrong check digits');
        $this->assertNull(LeiService::leiNumber('529900T8BM49AURSDO5'), 'too short');
        $this->assertNull(LeiService::leiNumber('529900T8BM49AURSDOAB'), 'check digits must be digits');
        $this->assertNull(LeiService::leiNumber(''));
    }

    public function testTransferRefusal(): void
    {
        $this->assertNull(LeiService::transferRefusal(null), 'GLEIF did not answer: the issuer decides');
        $this->assertSame('leiTransferNotFound', LeiService::transferRefusal([]));
        $this->assertNull(LeiService::transferRefusal(['lei' => 'X', 'lei_status' => 'LAPSED']), 'a lapsed LEI is what a transfer renews');
        $this->assertNull(LeiService::transferRefusal(['lei' => 'X', 'lei_status' => 'ISSUED']));
        $this->assertSame('leiTransferNotTransferable', LeiService::transferRefusal(['lei' => 'X', 'lei_status' => 'RETIRED']));
        $this->assertSame('leiTransferNotTransferable', LeiService::transferRefusal(['lei' => 'X', 'lei_status' => 'annulled']));
    }

    public function testAlreadyManagedByTheVendorsIssuer(): void
    {
        $rapidLei = LeiService::ISSUER_LOUS['GGS'];
        $managed  = ['lei' => '984500Y98A72HFEF4B43', 'lei_status' => 'LAPSED', 'managing_lou' => '529900T8BM49AURSDO55'];
        $other    = ['lei' => '5493001KJTIIGC8Y1R12', 'lei_status' => 'ISSUED', 'managing_lou' => '5493001KJTIIGC8Y1R12'];

        $this->assertSame('leiTransferAlreadyManaged', LeiService::transferRefusal($managed, $rapidLei));
        $this->assertNull(LeiService::transferRefusal($other, $rapidLei));
        $this->assertNull(LeiService::transferRefusal($managed), 'no issuer known for the vendor: no check');
        $this->assertSame('leiTransferNotTransferable', LeiService::transferRefusal(['lei_status' => 'RETIRED'] + $managed, $rapidLei), 'retired is the first reason');
    }

    public function testSignatoryContactRequiredForTransfer(): void
    {
        $name = ['first_name' => 'John', 'last_name' => 'Doe'];
        $this->assertSame($name, LeiService::signingAuthority($name));

        $this->assertNull(LeiService::signingAuthority($name, $error, true));
        $this->assertSame(['leiFieldRequired', 'signing_email'], $error);

        $this->assertNull(LeiService::signingAuthority($name + ['email' => 'john.doe@example.com'], $error, true));
        $this->assertSame(['leiFieldRequired', 'signing_phone'], $error);

        $this->assertNull(LeiService::signingAuthority($name + ['email' => 'not-an-email', 'phone' => '+371 20000000'], $error, true));
        $this->assertSame(['leiFieldInvalid', 'signing_email'], $error);

        $this->assertNull(LeiService::signingAuthority($name + ['email' => 'john.doe@example.com', 'phone' => 'call me'], $error, true));
        $this->assertSame(['leiFieldInvalid', 'signing_phone'], $error);

        $this->assertSame($name + ['email' => 'john.doe@example.com', 'phone' => '+371 20000000'],
            LeiService::signingAuthority($name + ['email' => ' john.doe@example.com ', 'phone' => '+371 20000000'], $error, true));
    }

    public function testNewItemShape(): void
    {
        $response = ['order' => ['id' => 10, 'status' => 'active'], 'items' => [[
            'id'           => 20,
            'lei_number'   => '529900t8bm49aursdo55',
            'vendor'       => ['id' => 'R-1', 'status' => 'active'],
            'subscription' => ['begin' => '2026-12-07T10:00:00+00:00', 'end' => '2027-12-07T00:00:00+00:00'],
            'organization' => ['name' => 'Example SIA', 'registration_number' => '40000000000', 'jurisdiction' => 'LV', 'registration_authority_id' => 'RA000412'],
            'signatory'    => ['first_name' => 'John', 'last_name' => 'Doe', 'title' => null, 'phone' => '+371 20000000', 'email' => 'john.doe@example.com'],
        ]]];
        $stored = LeiServiceProbe::details(['isTransfer' => true], $response);

        $this->assertSame('active', $stored['status']);
        $this->assertSame('active', $stored['itemStatus']);
        $this->assertSame('R-1', $stored['vendorOrderId']);
        $this->assertSame('529900T8BM49AURSDO55', $stored['leiNumber']);
        $this->assertSame('RA000412', $stored['registrationAuthorityId']);
        $this->assertSame('2026-12-07T10:00:00+00:00', $stored['validFrom']);
        $this->assertSame('2027-12-07T00:00:00+00:00', $stored['validTill']);
        $this->assertSame('Example SIA', $stored['legalName']);
        $this->assertSame(['first_name' => 'John', 'last_name' => 'Doe', 'phone' => '+371 20000000', 'email' => 'john.doe@example.com'], $stored['signingAuthority']);
        $this->assertTrue($stored['isTransfer'], 'the gateway no longer says is_renewal / transfer: the module keeps what it ordered');
    }

    public function testOldItemShapeStillRead(): void
    {
        $response = ['order' => ['id' => 10, 'status' => 'processing'], 'items' => [[
            'id' => 20, 'status' => 'need_action', 'valid_from' => '2026-01-01', 'valid_till' => '2027-01-01', 'registration_authority_id' => 'RA1', 'is_renewal' => true,
        ]]];
        $stored = LeiServiceProbe::details([], $response);

        $this->assertSame('need_action', $stored['itemStatus']);
        $this->assertSame('need_action', LeiService::displayStatus($stored));
        $this->assertSame('2027-01-01', $stored['validTill']);
        $this->assertSame('RA1', $stored['registrationAuthorityId']);
        $this->assertTrue($stored['isRenewal']);
    }

    public function testRefusedTransferStaysFailed(): void
    {
        $response = ['order' => ['id' => 10, 'status' => 'failed'], 'items' => [['id' => 20, 'vendor' => ['id' => null, 'status' => 'pending']]]];

        $transfer = LeiServiceProbe::details(['isTransfer' => true], $response);
        $this->assertSame('failed', $transfer['status']);
        $this->assertTrue(LeiService::transferRefused($transfer));

        // a registration's failed is the issuer still working on it: kept open
        $registration = LeiServiceProbe::details([], $response);
        $this->assertSame('pending', $registration['status']);
        $this->assertFalse(LeiService::transferRefused($registration));
    }
}
