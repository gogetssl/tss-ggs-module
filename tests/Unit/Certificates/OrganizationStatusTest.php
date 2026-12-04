<?php

namespace Tests\Unit\Certificates;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Certificates\OrganizationStatus;
use TSSGGSModule\Server\app\services\SSLStepThree;

/** organization of an OV / EV order: where its ID is, which validation is shown, how a status reads */
class OrganizationStatusTest extends TestCase
{
    public function testOrganizationIdFromTheOrderItems(): void
    {
        $this->assertSame(303032, OrganizationStatus::organizationId(['items' => [['id' => 1, 'organization' => ['id' => 303032]]]]));
        $this->assertSame(0, OrganizationStatus::organizationId(['items' => [['id' => 1]]]));
        $this->assertSame(0, OrganizationStatus::organizationId([]));
    }

    public function testValidationOfTheCertificateType(): void
    {
        $organization = ['validations' => [
            ['category' => 'tls', 'type' => 'OV', 'status' => 'Approved', 'begin' => '2026-12-01', 'end' => '2027-12-01'],
            ['category' => 'tls', 'type' => 'EV', 'status' => 'pending', 'begin' => null, 'end' => null],
            ['category' => 'cs', 'type' => 'OV', 'status' => 'rejected'],
        ]];

        $this->assertSame(['status' => 'approved', 'begin' => '2026-12-01', 'end' => '2027-12-01'], OrganizationStatus::validation($organization, 'ov'));
        $this->assertSame('pending', OrganizationStatus::validation($organization, 'EV')['status']);
        $this->assertNull(OrganizationStatus::validation(['validations' => []], 'OV'));
        $this->assertNull(OrganizationStatus::validation(null, 'OV'));
    }

    public function testTone(): void
    {
        $this->assertSame('completed', OrganizationStatus::tone('Approved'));
        $this->assertSame('completed', OrganizationStatus::tone('valid'));
        $this->assertSame('failed', OrganizationStatus::tone('rejected'));
        $this->assertSame('pending', OrganizationStatus::tone('pending'));
        $this->assertSame('pending', OrganizationStatus::tone('in_review'));
    }

    public function testOrganizationNameIsTheCompanyNotThePerson(): void
    {
        $person = ['firstname' => 'Ann', 'lastname' => 'Lee'];

        $this->assertSame('Company Ltd', SSLStepThree::organizationName($person + ['organization_name' => ' Company Ltd ', 'orgname' => 'Other']));
        $this->assertSame('Other', SSLStepThree::organizationName($person + ['organization_name' => '', 'orgname' => 'Other']));
        $this->assertSame('Client Co', SSLStepThree::organizationName($person + ['clientsdetails' => ['companyname' => 'Client Co']]));
        $this->assertSame('Ann Lee', SSLStepThree::organizationName($person));
    }
}
