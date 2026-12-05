<?php

declare(strict_types=1);

namespace PaySafe\Tests\Unit;

use PaySafe\Model\Payment;
use PaySafe\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    public function testAutoPagingFollowsCursorsAndKeepsFilters(): void
    {
        [$client, $http] = Fixtures::client();
        $item = Fixtures::load('getPayment')['responses']['200']['body'];
        $http->json(200, ['object' => 'list', 'data' => [['id' => 'pay_1'] + $item, ['id' => 'pay_2'] + $item], 'has_more' => true, 'next_cursor' => 'c2']);
        $http->json(200, ['object' => 'list', 'data' => [['id' => 'pay_3'] + $item], 'has_more' => false, 'next_cursor' => null]);

        $page = $client->payments->list(['status' => 'succeeded', 'limit' => 2]);
        self::assertCount(2, $page);
        self::assertTrue($page->hasMore);
        $ids = [];
        foreach ($page->autoPagingIterator() as $payment) {
            self::assertInstanceOf(Payment::class, $payment);
            $ids[] = $payment->id;
        }
        self::assertSame(['pay_1', 'pay_2', 'pay_3'], $ids);
        self::assertCount(2, $http->requests);
        self::assertSame('cursor=c2&status=succeeded&limit=2', $http->requests[1]->getUri()->getQuery());
    }

    public function testLastPageHasNoNext(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(200, ['object' => 'list', 'data' => [], 'has_more' => false, 'next_cursor' => null]);
        $page = $client->customers->list();
        self::assertNull($page->nextPage());
        self::assertSame([], iterator_to_array($page));
        self::assertSame('list', $page->jsonSerialize()['object']);
    }
}
