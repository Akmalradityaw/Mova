<?php

/**
 * Case: Relations — belongsTo/hasMany lazy + with() eager loading.
 *
 * Uses rel_authors / rel_books scratch tables on the default connection.
 * Proves eager loading collapses N+1 queries into 1 via a counting connection.
 */

use Mova\Database\Connection;
use Mova\Database\Model;
use Mova\Database\Blueprint;
use Mova\Database\QueryBuilder;
use Mova\Database\Relations\BelongsTo;
use Mova\Database\Relations\HasMany;
use Mova\Database\Schema;
use Mova\Tests\Runner;

$app = app_boot(false);
$conn = db_connection();

$TABLE_A = 'rel_authors';
$TABLE_B = 'rel_books';

class RelAuthor extends Model
{
    protected string $table = 'rel_authors';
    protected array $fillable = ['name'];

    public function books(): HasMany
    {
        return $this->hasMany(RelBook::class, 'author_id');
    }
}

class RelBook extends Model
{
    protected string $table = 'rel_books';
    protected array $fillable = ['author_id', 'title'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(RelAuthor::class, 'author_id');
    }
}

class RelCountingConnection extends Connection
{
    public static int $queries = 0;

    public function statement(string $query, array $params = []): \PDOStatement
    {
        static::$queries++;

        return parent::statement($query, $params);
    }
}

return [
    'setup tables + seed' => function () use ($conn, $TABLE_A, $TABLE_B) {
        Schema::setConnection($conn);
        Schema::dropIfExists($TABLE_B);
        Schema::dropIfExists($TABLE_A);

        Schema::create($TABLE_A, function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create($TABLE_B, function (Blueprint $t) {
            $t->id();
            $t->integer('author_id')->nullable();
            $t->string('title');
        });

        $a1 = (int) (new QueryBuilder($conn, $TABLE_A))->insert(['name' => 'Author A']);
        $a2 = (int) (new QueryBuilder($conn, $TABLE_A))->insert(['name' => 'Author B']);
        (new QueryBuilder($conn, $TABLE_B))->insert(['author_id' => $a1, 'title' => 'Book One']);
        (new QueryBuilder($conn, $TABLE_B))->insert(['author_id' => $a1, 'title' => 'Book Two']);
        (new QueryBuilder($conn, $TABLE_B))->insert(['author_id' => $a2, 'title' => 'Book Three']);
        (new QueryBuilder($conn, $TABLE_B))->insert(['author_id' => null, 'title' => 'Orphan Book']);

        Runner::assertSame(2, (new QueryBuilder($conn, $TABLE_A))->count());
        Runner::assertSame(4, (new QueryBuilder($conn, $TABLE_B))->count());
    },

    'whereIn filters by list' => function () use ($conn, $TABLE_B) {
        $rows = (new QueryBuilder($conn, $TABLE_B))->whereIn('title', ['Book One', 'Book Three'])->get();
        Runner::assertCount(2, $rows);
    },

    'whereIn empty list matches nothing' => function () use ($conn, $TABLE_B) {
        $rows = (new QueryBuilder($conn, $TABLE_B))->whereIn('title', [])->get();
        Runner::assertCount(0, $rows);
        Runner::assertSame(0, (new QueryBuilder($conn, $TABLE_B))->whereIn('title', [])->count());
    },

    'belongsTo lazy-loads parent' => function () {
        $book = RelBook::query()->where('title', '=', 'Book One')->first();
        $book = RelBook::newFromBuilder($book);
        Runner::assertSame('Author A', $book->author->name);
    },

    'belongsTo null FK returns null' => function () {
        $book = RelBook::query()->where('title', '=', 'Orphan Book')->first();
        $book = RelBook::newFromBuilder($book);
        Runner::assertNull($book->author);
    },

    'hasMany lazy-loads collection' => function () {
        $author = RelAuthor::query()->where('name', '=', 'Author A')->first();
        $author = RelAuthor::newFromBuilder($author);
        $books = $author->books;
        Runner::assertCount(2, $books);
        Runner::assertSame('Book One', $books[0]->title);
    },

    'Model::with() hydrates models with relations attached' => function () {
        $books = RelBook::with('author')->orderBy('id')->get();
        Runner::assertCount(4, $books);
        Runner::assertInstanceOf(RelBook::class, $books[0]);
        Runner::assertInstanceOf(RelAuthor::class, $books[0]->author);
        Runner::assertSame('Author A', $books[0]->author->name);
        Runner::assertNull($books[3]->author);
    },

    'eager loading uses 2 queries, lazy uses N+1' => function () use ($app) {
        $name = $app->config('database.default');
        $counting = new RelCountingConnection($app->config('database.connections.' . $name));
        // Route lazy loads (which use the default Schema connection) through the counter.
        Schema::setConnection($counting);

        // Eager: 1 base + 1 relation query for 4 books.
        RelCountingConnection::$queries = 0;
        $books = (new QueryBuilder($counting, 'rel_books'))
            ->setModel(RelBook::class)->with('author')->orderBy('id')->get();
        foreach ($books as $book) {
            $book->author;
        }
        Runner::assertSame(2, RelCountingConnection::$queries);

        // Lazy: 1 base + 1 query per book with an author
        // (the orphan book short-circuits on null FK: 1 + 3).
        RelCountingConnection::$queries = 0;
        $plain = (new QueryBuilder($counting, 'rel_books'))
            ->setModel(RelBook::class)->orderBy('id')->get();
        foreach ($plain as $book) {
            $book->author;
        }
        Runner::assertSame(4, RelCountingConnection::$queries);
    },

    'default FK follows snake_case convention' => function () use ($conn) {
        $belongsTo = new \Mova\Database\Relations\BelongsTo($conn, new RelBook(), RelAuthor::class);
        $method = new ReflectionMethod($belongsTo, 'foreignKey');
        Runner::assertSame('rel_author_id', $method->invoke($belongsTo));

        $hasMany = new \Mova\Database\Relations\HasMany($conn, new RelAuthor(), RelBook::class);
        $method = new ReflectionMethod($hasMany, 'foreignKey');
        Runner::assertSame('rel_author_id', $method->invoke($hasMany));
    },

    'unknown relation name throws' => function () {
        Runner::assertThrows(\RuntimeException::class, function () {
            RelBook::with('nope')->get();
        });
    },

    'non-relation method as property throws LogicException' => function () {
        $book = new RelBook();
        Runner::assertThrows(\LogicException::class, function () use ($book) {
            $book->save;
        });
    },

    'cleanup tables' => function () use ($conn, $TABLE_A, $TABLE_B) {
        Schema::setConnection($conn);
        Schema::dropIfExists($TABLE_B);
        Schema::dropIfExists($TABLE_A);
        Runner::assertFalse(Schema::hasTable($TABLE_B));
    },
];
