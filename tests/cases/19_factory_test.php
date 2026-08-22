<?php

/**
 * Case: Database Factory
 *
 * Tests Factory make/create/createMany/count/state + Model::factory()
 * end-to-end on a MySQL scratch table.
 */

use Mova\Database\Blueprint;
use Mova\Database\Factories\Factory;
use Mova\Database\Model;
use Mova\Database\Schema;
use Mova\Tests\Runner;

$app = app_boot(false);
$conn = db_connection();
Schema::setConnection($conn);

$TABLE = 'test_qa_factory';
Schema::dropIfExists($TABLE);
Schema::create($TABLE, function (Blueprint $t) {
    $t->id();
    $t->string('name');
    $t->integer('price')->nullable();
});

// ─── Test class (global namespace) ─────────

class TestFactoryProduct extends Model
{
    protected string $table = 'test_qa_factory';
    protected array $fillable = ['name', 'price'];

    public function newFactory(): ?Factory
    {
        return new TestFactoryProductFactory();
    }
}

class TestFactoryProductFactory extends Factory
{
    protected string $model = TestFactoryProduct::class;

    public function definition(): array
    {
        return [
            'name'  => 'Product-' . bin2hex(random_bytes(3)),
            'price' => 100,
        ];
    }
}

return [
    'Factory::make() produces Model without save' => function () use ($conn, $TABLE) {
        $factory = new TestFactoryProductFactory();
        $model = $factory->make();
        Runner::assertInstanceOf(TestFactoryProduct::class, $model);
        Runner::assertNotNull($model->name);
        Runner::assertSame(100, $model->price);
        Runner::assertSame(0, (new \Mova\Database\QueryBuilder($conn, $TABLE))->count());
    },

    'Factory::make() override attributes' => function () use ($conn, $TABLE) {
        $factory = new TestFactoryProductFactory();
        $model = $factory->make(['name' => 'Custom', 'price' => 500]);
        Runner::assertSame('Custom', $model->name);
        Runner::assertSame(500, $model->price);
    },

    'Factory::make() attribute callable evaluated' => function () use ($conn, $TABLE) {
        $factory = new TestFactoryProductFactory();
        $model = $factory->make(['price' => fn () => 999]);
        Runner::assertSame(999, $model->price);
    },

    'Factory::create() persists to DB' => function () use ($conn, $TABLE) {
        $factory = new TestFactoryProductFactory();
        $model = $factory->create(['name' => 'Saved-Product', 'price' => 123]);
        Runner::assertNotNull($model->id, 'must have id');
        Runner::assertSame(1, (new \Mova\Database\QueryBuilder($conn, $TABLE))->where('name', '=', 'Saved-Product')->count());
    },

    'Factory::count() + createMany()' => function () use ($conn, $TABLE) {
        // Recreate table so the count is deterministic (no leftover from other tests)
        Schema::dropIfExists($TABLE);
        Schema::create($TABLE, function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->integer('price')->nullable();
        });

        $factory = (new TestFactoryProductFactory())->count(3);
        $models = $factory->createMany();
        Runner::assertCount(3, $models);
        Runner::assertSame(3, (new \Mova\Database\QueryBuilder($conn, $TABLE))->count());
    },

    'Factory::makeMany() without save' => function () use ($conn, $TABLE) {
        $factory = (new TestFactoryProductFactory())->count(2);
        $models = $factory->makeMany();
        Runner::assertCount(2, $models);
        Runner::assertInstanceOf(TestFactoryProduct::class, $models[0]);
    },

    'Factory::state() modifies definition' => function () use ($conn, $TABLE) {
        $factory = (new TestFactoryProductFactory())->state(fn (array $data) => ['price' => $data['price'] + 50]);
        $model = $factory->make();
        Runner::assertSame(150, $model->price);
    },

    'Model::factory() static accessor via newFactory()' => function () use ($conn, $TABLE) {
        $factory = TestFactoryProduct::factory();
        Runner::assertInstanceOf(Factory::class, $factory);
        Runner::assertInstanceOf(TestFactoryProduct::class, $factory->make());
    },

    'Model magic __set/__get + save()' => function () use ($conn, $TABLE) {
        $model = new TestFactoryProduct();
        $model->name = 'Magic-Save';
        $model->price = 42;
        $ok = $model->save();
        Runner::assertTrue($ok);
        Runner::assertNotNull($model->id);
    },

    'Model find() + fresh()' => function () use ($conn, $TABLE) {
        $model = TestFactoryProduct::factory()->create(['name' => 'Find-Me']);
        $found = (new TestFactoryProduct())->find($model->id);
        Runner::assertNotNull($found);
        Runner::assertSame('Find-Me', $found['name']);

        $model->name = 'Changed';
        $fresh = $model->fresh();
        Runner::assertNotNull($fresh);
        Runner::assertSame('Find-Me', $fresh->name, 'fresh() must re-fetch from DB');
    },

    'cleanup scratch table' => function () use ($conn, $TABLE) {
        Schema::dropIfExists($TABLE);
        Runner::assertFalse(Schema::hasTable($TABLE));
    },
];
