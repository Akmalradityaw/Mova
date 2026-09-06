<?php

/**
 * Case: Database Insert
 *
 * Demonstrates every supported way to insert data: raw QueryBuilder,
 * Model::create (fillable-guarded), Model::save (magic setters),
 * Factory::create, and atomic multi-row transactions.
 */

use Mova\Database\Blueprint;
use Mova\Database\Factories\Factory;
use Mova\Database\Model;
use Mova\Database\QueryBuilder;
use Mova\Database\Schema;
use Mova\Tests\Runner;

$app = app_boot(false);
$conn = db_connection();
Schema::setConnection($conn);

$TABLE = 'test_qa_insert';
Schema::dropIfExists($TABLE);
Schema::create($TABLE, function (Blueprint $t) {
    $t->id();
    $t->string('name');
    $t->integer('price')->nullable();
});

// ─── Test class (global namespace) ─────────

class InsProduct extends Model
{
    protected string $table = 'test_qa_insert';
    protected array $fillable = ['name', 'price'];

    public function newFactory(): ?Factory
    {
        return new InsProductFactory();
    }
}

class InsProductFactory extends Factory
{
    protected string $model = InsProduct::class;

    public function definition(): array
    {
        return [
            'name' => 'Insert-' . bin2hex(random_bytes(3)),
            'price' => 50,
        ];
    }
}

return [
    'QueryBuilder::insert returns id and persists row' => function () use ($conn, $TABLE) {
        $id = (new QueryBuilder($conn, $TABLE))->insert(['name' => 'Raw-Insert', 'price' => 10]);
        Runner::assertTrue($id !== '' && $id !== '0');

        $row = (new QueryBuilder($conn, $TABLE))->where('id', '=', $id)->first();
        Runner::assertSame('Raw-Insert', $row['name']);
    },

    'Model::create guards fillable and returns fresh row' => function () use ($TABLE) {
        $model = new InsProduct();
        $row = $model->create(['name' => 'Model-Create', 'price' => 20, 'hacker' => 'ignored']);

        Runner::assertSame('Model-Create', $row['name']);
        Runner::assertFalse(array_key_exists('hacker', $row));
    },

    'Model::save via magic setters populates id' => function () {
        $model = new InsProduct();
        $model->name = 'Magic-Insert';
        $model->price = 30;

        Runner::assertTrue($model->save());
        Runner::assertNotNull($model->id);

        $found = (new InsProduct())->find($model->id);
        Runner::assertSame('Magic-Insert', $found['name']);
    },

    'Factory::create persists with definition defaults' => function () use ($conn, $TABLE) {
        $before = (new QueryBuilder($conn, $TABLE))->count();
        $model = (new InsProductFactory())->create(['name' => 'Factory-Insert']);

        Runner::assertNotNull($model->id);
        Runner::assertSame($before + 1, (new QueryBuilder($conn, $TABLE))->count());
    },

    'Loop insert for bulk rows' => function () use ($conn, $TABLE) {
        $before = (new QueryBuilder($conn, $TABLE))->count();
        $qb = new QueryBuilder($conn, $TABLE);

        foreach (['Bulk-A', 'Bulk-B', 'Bulk-C'] as $i => $name) {
            $qb->insert(['name' => $name, 'price' => ($i + 1) * 5]);
        }

        Runner::assertSame($before + 3, (new QueryBuilder($conn, $TABLE))->count());
    },

    'Transaction commits all rows atomically' => function () use ($conn, $TABLE) {
        $before = (new QueryBuilder($conn, $TABLE))->count();

        // List format: the same statement twice would collapse as map keys.
        $ok = $conn->transaction([
            ["INSERT INTO `{$TABLE}` (`name`, `price`) VALUES (?, ?)", ['Tx-One', 1]],
            ["INSERT INTO `{$TABLE}` (`name`, `price`) VALUES (?, ?)", ['Tx-Two', 2]],
        ]);

        Runner::assertTrue($ok);
        Runner::assertSame($before + 2, (new QueryBuilder($conn, $TABLE))->count());
    },

    'Transaction rolls back on failure' => function () use ($conn, $TABLE) {
        $before = (new QueryBuilder($conn, $TABLE))->count();

        $ok = $conn->transaction([
            "INSERT INTO `{$TABLE}` (`name`, `price`) VALUES (?, ?)" => ['Tx-Ghost', 9],
            'INSERT INTO `table_yang_tidak_ada` (`name`) VALUES (?)' => ['boom'],
        ]);

        Runner::assertFalse($ok);
        Runner::assertSame($before, (new QueryBuilder($conn, $TABLE))->count());
    },

    'cleanup scratch table' => function () use ($conn, $TABLE) {
        Schema::setConnection($conn);
        Schema::dropIfExists($TABLE);
        Runner::assertFalse(Schema::hasTable($TABLE));
    },
];
