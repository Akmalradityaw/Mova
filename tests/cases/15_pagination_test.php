<?php

/**
 * Case: Pagination — Paginator
 *
 * Tests Paginator unit: items/total/perPage/currentPage/lastPage,
 * hasPrevious/hasNext, previousPageUrl/nextPageUrl, links(), toArray().
 */

use Mova\Pagination\Paginator;
use Mova\Tests\Runner;

$app = app_boot(false);

return [
    'total/perPage/currentPage computed correctly' => function () {
        $p = new Paginator(range(1, 5), 23, 5, 1);
        Runner::assertSame(5, $p->perPage());
        Runner::assertSame(23, $p->total());
        Runner::assertSame(1, $p->currentPage());
        Runner::assertSame(5, $p->lastPage());
        Runner::assertCount(5, $p->items());
    },

    'currentPage limited to minimum 1' => function () {
        $p = new Paginator([], 0, 10, 0);
        Runner::assertSame(1, $p->currentPage());
        Runner::assertSame(1, $p->lastPage(), '0 items still 1 page');
    },

    'lastPage rounds up' => function () {
        $p = new Paginator(range(1, 7), 7, 3, 1);
        Runner::assertSame(3, $p->lastPage());
    },

    'hasNextPage/hasPreviousPage' => function () {
        $p = new Paginator(range(1, 5), 23, 5, 1);
        Runner::assertTrue($p->hasNextPage());
        Runner::assertFalse($p->hasPreviousPage());

        $mid = new Paginator(range(1, 5), 23, 5, 3);
        Runner::assertTrue($mid->hasPreviousPage());
        Runner::assertTrue($mid->hasNextPage());

        $last = new Paginator(range(1, 3), 23, 5, 5);
        Runner::assertFalse($last->hasNextPage());
        Runner::assertTrue($last->hasPreviousPage());
    },

    'nextPageUrl/previousPageUrl format' => function () {
        $p = new Paginator(range(1, 5), 23, 5, 2, '/users');
        Runner::assertSame('/users?page=3', $p->nextPageUrl());
        Runner::assertSame('/users?page=1', $p->previousPageUrl());
    },

    'nextPageUrl uses & when path already has query string' => function () {
        $p = new Paginator(range(1, 5), 23, 5, 2, '/users?sort=asc');
        Runner::assertSame('/users?sort=asc&page=3', $p->nextPageUrl());
    },

    'nextPageUrl null when on last page' => function () {
        $p = new Paginator(range(1, 5), 23, 5, 5);
        Runner::assertNull($p->nextPageUrl());
    },

    'previousPageUrl null when on first page' => function () {
        $p = new Paginator(range(1, 5), 23, 5, 1);
        Runner::assertNull($p->previousPageUrl());
    },

    'links() returns empty when only 1 page' => function () {
        $p = new Paginator(range(1, 2), 2, 10, 1);
        Runner::assertSame('', $p->links());
    },

    'links() contains nav + pages + prev/next' => function () {
        $p = new Paginator(range(1, 2), 21, 10, 2, '/items');
        $html = $p->links();
        Runner::assertStringContains('<nav', $html);
        Runner::assertStringContains('&larr; Prev', $html);
        Runner::assertStringContains('Next &rarr;', $html);
        Runner::assertStringContains('page=1', $html);
        Runner::assertStringContains('page=3', $html);
        Runner::assertStringContains('>2<', $html); // current page badge number 2
    },

    'links() middle page renders all numbers' => function () {
        $p = new Paginator(range(1, 10), 100, 10, 3, '/x');
        $html = $p->links();
        foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', '10'] as $num) {
            Runner::assertStringContains($num, $html);
        }
    },

    'toArray() structure correct' => function () {
        $p = new Paginator([['id' => 1]], 23, 5, 2);
        $arr = $p->toArray();
        Runner::assertArrayHasKey('data', $arr);
        Runner::assertArrayHasKey('total', $arr);
        Runner::assertArrayHasKey('per_page', $arr);
        Runner::assertArrayHasKey('current_page', $arr);
        Runner::assertArrayHasKey('last_page', $arr);
        Runner::assertSame(23, $arr['total']);
        Runner::assertSame(2, $arr['current_page']);
    },
];
