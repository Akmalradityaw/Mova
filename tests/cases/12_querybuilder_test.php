<?php

/**
 * Case: Database — QueryBuilder (MySQL mova_db, scratch table)
 *
 * Tests insert/get/first/where/orderBy/limit/offset/count/update/delete/paginate.
 */

use Mova\Database\Blueprint;
use Mova\Database\QueryBuilder;
use Mova\Database\Schema;
use Mova\Tests\Runner;

$app = app_boot(false);
$conn = db_connection();
Schema::setConnection($conn);

$TABLE = 'test_qa_query';

function qa_seed(): void
{
    global $conn, $TABLE;
    Schema::dropIfExists($TABLE);
    Schema::create($TABLE, function (Blueprint $t) {
        $t->id();
        $t->string('name');
        $t->integer('score');
    });

    $qb = new QueryBuilder($conn, $TABLE);
    $qb->insert(['name' => 'Alpha', 'score' => 10]);
    $qb->insert(['name' => 'Bravo', 'score' => 20]);
    $qb->insert(['name' => 'Charlie', 'score' => 30]);
}

return [
    'insert + count' => function () use ($conn, $TABLE) {
        qa_seed();
        Runner::assertSame(3, (new QueryBuilder($conn, $TABLE))->count());
    },

    'get() returns all' => function () use ($conn, $TABLE) {
        qa_seed();
        $rows = (new QueryBuilder($conn, $TABLE))->get();
        Runner::assertCount(3, $rows);
        Runner::assertArrayHasKey('name', $rows[0]);
    },

    'where() filters' => function () use ($conn, $TABLE) {
        qa_seed();
        $rows = (new QueryBuilder($conn, $TABLE))->where('name', '=', 'Bravo')->get();
        Runner::assertCount(1, $rows);
        Runner::assertSame('Bravo', $rows[0]['name']);
    },

    'where() + count' => function () use ($conn, $TABLE) {
        qa_seed();
        $count = (new QueryBuilder($conn, $TABLE))->where('score', '>', 15)->count();
        Runner::assertSame(2, $count);
    },

    'first() returns first row limited to 1' => function () use ($conn, $TABLE) {
        qa_seed();
        // With specific where — 1 row
        $row = (new QueryBuilder($conn, $TABLE))->where('name', '=', 'Charlie')->first();
        Runner::assertNotNull($row);
        Runner::assertSame('Charlie', $row['name']);
    },

    'orderBy ASC' => function () use ($conn, $TABLE) {
        qa_seed();
        $rows = (new QueryBuilder($conn, $TABLE))->orderBy('score')->get();
        Runner::assertSame('Alpha', $rows[0]['name']);
        Runner::assertSame('Charlie', $rows[2]['name']);
    },

    'orderBy DESC' => function () use ($conn, $TABLE) {
        qa_seed();
        $rows = (new QueryBuilder($conn, $TABLE))->orderBy('score', 'DESC')->get();
        Runner::assertSame('Charlie', $rows[0]['name']);
    },

    'limit + offset' => function () use ($conn, $TABLE) {
        qa_seed();
        $rows = (new QueryBuilder($conn, $TABLE))->orderBy('score')->limit(1)->offset(1)->get();
        Runner::assertCount(1, $rows);
        Runner::assertSame('Bravo', $rows[0]['name'], 'offset 1 must be Bravo');
    },

    'update() changes based on where' => function () use ($conn, $TABLE) {
        qa_seed();
        $affected = (new QueryBuilder($conn, $TABLE))->where('name', '=', 'Alpha')->update(['score' => 11]);
        Runner::assertSame(1, $affected);

        $row = (new QueryBuilder($conn, $TABLE))->where('name', '=', 'Alpha')->first();
        Runner::assertSame(11, $row['score']);
    },

    'delete() removes based on where' => function () use ($conn, $TABLE) {
        qa_seed();
        $deleted = (new QueryBuilder($conn, $TABLE))->where('name', '=', 'Bravo')->delete();
        Runner::assertSame(1, $deleted);
        Runner::assertSame(2, (new QueryBuilder($conn, $TABLE))->count());
    },

    'paginate() produces Paginator + items' => function () use ($conn, $TABLE) {
        qa_seed();
        $_SERVER['REQUEST_URI'] = '/items';
        $paginator = (new QueryBuilder($conn, $TABLE))->paginate(2, 1);
        Runner::assertInstanceOf(\Mova\Pagination\Paginator::class, $paginator);
        Runner::assertCount(2, $paginator->items());
        Runner::assertSame(3, $paginator->total());
        Runner::assertSame(2, $paginator->perPage());
        Runner::assertSame(1, $paginator->currentPage());
        Runner::assertSame(2, $paginator->lastPage());
        Runner::assertTrue($paginator->hasNextPage());
    },

    'cleanup scratch table' => function () use ($conn, $TABLE) {
        Schema::dropIfExists($TABLE);
        Runner::assertFalse(Schema::hasTable($TABLE));
    },
];
