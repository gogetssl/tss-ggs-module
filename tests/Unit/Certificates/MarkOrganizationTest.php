<?php

namespace Tests\Unit\Certificates;

use TSSGGSModule\App\Libs\ProductLines\MarkCertificateService;
use PHPUnit\Framework\TestCase;

/** MC-3: the organization and its contacts from the mark certificate details are kept with the order */
class MarkOrganizationTest extends TestCase
{
    private function apply(array $stored, array $item): array
    {
        $method = new \ReflectionMethod(MarkCertificateService::class, 'applyItem');
        $method->setAccessible(true);
        return $method->invoke(null, $stored, $item);
    }

    public function testOrganizationAndContactsAreStored(): void
    {
        $stored = $this->apply([], [
            'organization' => ['id' => 302806, 'name' => 'Example Ltd', 'assumed_name' => null, 'unit' => 'IT', 'address' => 'Street 1', 'address_2' => '',
                               'locality' => 'Riga', 'state' => null, 'postal_code' => 'LV-1010', 'country' => 'LV', 'phone' => '+371 1', 'duns' => null],
            'contacts'     => ['administrator' => ['first_name' => 'Ann', 'last_name' => 'Lee', 'title' => 'CTO', 'email' => 'ann@domain.tld', 'phone' => '+371 2']],
        ]);

        $this->assertSame('302806', $stored['organization']['id']);
        $this->assertSame('Example Ltd', $stored['organization']['name']);
        $this->assertSame('', $stored['organization']['assumedName']);
        $this->assertSame('LV-1010', $stored['organization']['postalCode']);
        $this->assertSame('', $stored['organization']['duns']);
        $this->assertSame(['firstName' => 'Ann', 'lastName' => 'Lee', 'title' => 'CTO', 'email' => 'ann@domain.tld', 'phone' => '+371 2'], $stored['contacts']['administrator']);
        $this->assertArrayNotHasKey('technical', $stored['contacts']);
    }

    public function testNothingKnownYet(): void
    {
        $stored = $this->apply(['organization' => ['name' => 'Kept']], ['contacts' => []]);

        $this->assertSame(['name' => 'Kept'], $stored['organization'], 'no organization in the answer keeps the stored one');
        $this->assertSame([], $stored['contacts']);
    }
}
