<?php

namespace Tests\Unit\Subscriptions;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Subscriptions\SubscriptionFeed;

/** SUB-5: subscriptions in GET /services/updates are kept per vendor and read again; anything else is left to the TLS sync */
class SubscriptionFeedTest extends TestCase
{
    public function testSubscriptionCategoriesOfBothVendors(): void
    {
        $this->assertSame('caas', SubscriptionFeed::kindOf(['category' => 'caas']));
        $this->assertSame('caas', SubscriptionFeed::kindOf(['category' => 'acme']));   // GoGetSSL's name
        $this->assertSame('ais', SubscriptionFeed::kindOf(['category' => ' AIS ']));
        $this->assertSame('', SubscriptionFeed::kindOf(['category' => 'tls']));
        $this->assertSame('', SubscriptionFeed::kindOf(['category' => 'code_signing']));
        $this->assertSame('', SubscriptionFeed::kindOf([]));
    }

    public function testKeepsOnlySubscriptionsPerVendor(): void
    {
        $feed = new SubscriptionFeed();
        $this->assertTrue($feed->add('TSS', ['id' => 456420, 'category' => 'caas', 'status' => 'active']));
        $this->assertTrue($feed->add('tss', ['id' => 458527, 'category' => 'ais', 'status' => 'active']));
        $this->assertTrue($feed->add('ggs', ['id' => 2206, 'category' => 'ais', 'status' => 'processing']));
        $this->assertTrue($feed->add('ggs', ['id' => 1990, 'category' => 'acme', 'status' => 'cancelled']));
        $this->assertFalse($feed->add('tss', ['id' => 458536, 'category' => 'tls', 'status' => 'pending']));
        $this->assertFalse($feed->add('tss', ['id' => 0, 'category' => 'caas']));
        $this->assertFalse($feed->add('tss', ['category' => 'ais']));

        $this->assertSame([
            'tss' => ['caas' => [456420], 'ais' => [458527]],
            'ggs' => ['ais' => [2206], 'caas' => [1990]],
        ], $feed->reported());
    }
}
