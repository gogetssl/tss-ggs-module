<?php

namespace Tests\Unit\Gateway;

use TSSGGSModule\App\Libs\Gateway\SSLTrustCenterApi;
use PHPUnit\Framework\TestCase;

/** Reads wait TIMEOUT, changes wait WRITE_TIMEOUT (the gateway waits up to 240 s for TheSSLStore, DOC-4) */
class TimeoutTest extends TestCase
{
    public function testReadsAndChangesWaitDifferently(): void
    {
        $api = new SSLTrustCenterApi('GGS', 'code', 'key');
        $this->assertSame(SSLTrustCenterApi::TIMEOUT, $api->timeoutFor('GET'));
        foreach(['POST', 'put', 'PATCH', 'DELETE'] as $method)
        {
            $this->assertSame(SSLTrustCenterApi::WRITE_TIMEOUT, $api->timeoutFor($method));
        }
        $this->assertGreaterThan(240, SSLTrustCenterApi::WRITE_TIMEOUT);
    }

    public function testPageTimeoutAppliesToEveryRequest(): void
    {
        $api = (new SSLTrustCenterApi('GGS', 'code', 'key'))->withTimeout(SSLTrustCenterApi::PAGE_TIMEOUT);
        $this->assertSame(SSLTrustCenterApi::PAGE_TIMEOUT, $api->timeoutFor('GET'));
        $this->assertSame(SSLTrustCenterApi::PAGE_TIMEOUT, $api->timeoutFor('POST'));
    }
}
