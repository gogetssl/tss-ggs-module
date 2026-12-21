<?php

namespace Tests\Unit\Certificates;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Certificates\UnconfirmedOrder;
use TSSGGSModule\App\Libs\Certificates\UnconfirmedOrderException;
use TSSGGSModule\App\Libs\Gateway\GatewayException;

/** M-30: an order request without answer must not lead to a second order */
class UnconfirmedOrderTest extends TestCase
{
    public function testOrderRequests(): void
    {
        $this->assertTrue(UnconfirmedOrder::isCreate('POST', '/certificates/tls'));
        $this->assertTrue(UnconfirmedOrder::isCreate('post', '/certificates/tls/incomplete'));
        $this->assertTrue(UnconfirmedOrder::isCreate('POST', '/certificates/code-guard'));
        $this->assertTrue(UnconfirmedOrder::isCreate('POST', '/pci'));
        $this->assertTrue(UnconfirmedOrder::isCreate('POST', '/lei'));
    }

    public function testOtherRequests(): void
    {
        $this->assertFalse(UnconfirmedOrder::isCreate('GET', '/certificates/tls'));
        $this->assertFalse(UnconfirmedOrder::isCreate('PUT', '/certificates/tls/abc-token'));
        // reissue, validation recheck, cancel, LEI confirm: no purchase
        $this->assertFalse(UnconfirmedOrder::isCreate('POST', '/certificates/tls/123'));
        $this->assertFalse(UnconfirmedOrder::isCreate('POST', '/certificates/tls/123/recheck'));
        $this->assertFalse(UnconfirmedOrder::isCreate('POST', '/orders/5/cancel'));
        $this->assertFalse(UnconfirmedOrder::isCreate('POST', '/lei/7/confirm'));
        // CodeGuard licence actions that buy nothing
        $this->assertFalse(UnconfirmedOrder::isCreate('POST', '/code-guard/5/suspend'));
        $this->assertFalse(UnconfirmedOrder::isCreate('PATCH', '/code-guard/5'));
        $this->assertFalse(UnconfirmedOrder::isCreate('GET', '/code-guard/5/product'));
    }

    /** every request that buys something is guarded, also the purchases on an existing order (review finding 3) */
    public function testPurchaseKinds(): void
    {
        $this->assertSame('order', UnconfirmedOrder::kindOf('POST', '/code-guard'));
        $this->assertSame('order', UnconfirmedOrder::kindOf('POST', '/certificates/tls'));
        $this->assertSame('order', UnconfirmedOrder::kindOf('POST', '/lei?x=1'));
        $this->assertSame('change', UnconfirmedOrder::kindOf('POST', '/certificates/tls/123/add-san'));
        $this->assertSame('change', UnconfirmedOrder::kindOf('POST', '/lei/7/renew'));
        $this->assertSame('change', UnconfirmedOrder::kindOf('put', '/code-guard/5/product'));
        $this->assertNull(UnconfirmedOrder::kindOf('POST', '/code-guard/5/product'));
        $this->assertNull(UnconfirmedOrder::kindOf('GET', '/lei/7/renew'));
    }

    /** an accepted new order without its item ID (or an invite order without its token) can not be followed (finding 17) */
    public function testAnswerWithoutTheOrdersIds(): void
    {
        $this->assertSame('', UnconfirmedOrder::missingInAnswer('POST', '/certificates/tls', ['order' => ['id' => 9], 'items' => [['id' => 10]]]));
        $this->assertSame('', UnconfirmedOrder::missingInAnswer('POST', '/pci', ['order' => ['id' => 9], 'items' => [['id' => 9]]]));
        $this->assertSame("the order's item ID", UnconfirmedOrder::missingInAnswer('POST', '/certificates/smime', ['order' => ['id' => 9]]));
        $this->assertSame("the order's item ID", UnconfirmedOrder::missingInAnswer('POST', '/lei', null));
        $this->assertSame("the order's item ID", UnconfirmedOrder::missingInAnswer('POST', '/code-guard', ['items' => [['id' => 0]]]));
        $this->assertSame("the order's token", UnconfirmedOrder::missingInAnswer('POST', '/certificates/tls/incomplete', ['items' => [['id' => 10]]]));
        $this->assertSame('', UnconfirmedOrder::missingInAnswer('POST', '/certificates/mc/incomplete', ['items' => [['id' => 10, 'token' => 'abc']]]));
        // purchases on an existing order and requests that buy nothing are not checked
        $this->assertSame('', UnconfirmedOrder::missingInAnswer('POST', '/certificates/tls/123/add-san', []));
        $this->assertSame('', UnconfirmedOrder::missingInAnswer('GET', '/certificates/tls', []));
    }

    public function testNoAnswer(): void
    {
        $this->assertTrue(UnconfirmedOrder::isNoAnswer(new GatewayException('timeout', 0)));
        $this->assertTrue(UnconfirmedOrder::isNoAnswer(new GatewayException('x', 502, 'GEX-2', 'vendor timeout')));
        $this->assertTrue(UnconfirmedOrder::isNoAnswer(new GatewayException('proxy', 504)));
        $this->assertTrue(UnconfirmedOrder::isNoAnswer(new GatewayException('proxy', 503)));
    }

    public function testAnswers(): void
    {
        // the gateway's own refusal: nothing was placed
        $this->assertFalse(UnconfirmedOrder::isNoAnswer(new GatewayException('bad CSR', 400, 'VAX-2', 'bad CSR')));
        $this->assertFalse(UnconfirmedOrder::isNoAnswer(new GatewayException('vendor said no', 502, 'GEX-1', 'refused')));
        $this->assertFalse(UnconfirmedOrder::isNoAnswer(new GatewayException('server', 500)));
        $this->assertFalse(UnconfirmedOrder::isNoAnswer(new \Exception('other', 0)));
        $this->assertFalse(UnconfirmedOrder::isNoAnswer(new UnconfirmedOrderException('blocked', 0)));
    }

    private function pending(array $payload): array
    {
        return ['at' => strtotime('2026-12-04 10:00:00'), 'category' => 'tls', 'payload' => $payload, 'found' => []];
    }

    public function testFitsSameProductAndDomain(): void
    {
        $pending = $this->pending(['product' => ['id' => 137, 'term' => 12], 'common_name' => ['name' => 'Domain.tld']]);
        $details = ['order' => ['id' => 9, 'date' => '2026-12-04 10:01:00'], 'items' => [['id' => 10, 'product_id' => '137', 'common_name' => 'domain.tld']]];

        $this->assertTrue(UnconfirmedOrder::fits($pending, $details));
    }

    public function testDoesNotFit(): void
    {
        $pending = $this->pending(['product' => ['id' => 137], 'common_name' => ['name' => 'domain.tld']]);

        // another product
        $this->assertFalse(UnconfirmedOrder::fits($pending, ['order' => ['date' => '2026-12-04 10:01:00'], 'items' => [['product_id' => 138]]]));
        // another domain
        $this->assertFalse(UnconfirmedOrder::fits($pending, ['order' => ['date' => '2026-12-04 10:01:00'], 'items' => [['product_id' => 137, 'common_name' => 'sub.abc.tld']]]));
        // placed long before the request
        $this->assertFalse(UnconfirmedOrder::fits($pending, ['order' => ['date' => '2026-12-03 09:00:00'], 'items' => [['product_id' => 137]]]));
        // product unknown
        $this->assertFalse(UnconfirmedOrder::fits($this->pending([]), ['items' => [['product_id' => 137]]]));
    }

    public function testGatewayClockOff(): void
    {
        // the sandbox dated an order placed at 14:27 UTC "12:27:26+00:00": still the order
        $pending = $this->pending(['product' => ['id' => 'digi_ssl123'], 'common_name' => ['name' => 'domain.tld']]);
        $pending['at'] = strtotime('2026-12-04T14:27:29+00:00');

        $this->assertTrue(UnconfirmedOrder::fits($pending, ['order' => ['date' => '2026-12-04T12:27:26+00:00'], 'items' => [['product_id' => 'digi_ssl123', 'domains' => [['name' => 'domain.tld']]]]]));
    }

    public function testFitsWithoutDomain(): void
    {
        // S/MIME, code signing: no domain in the request - the product and time decide
        $pending = $this->pending(['product' => ['id' => 'cs_ov', 'term' => 12]]);

        $this->assertTrue(UnconfirmedOrder::fits($pending, ['order' => ['date' => '2026-12-04 09:58:00'], 'items' => [['product_id' => 'CS_OV']]]));
    }
}
