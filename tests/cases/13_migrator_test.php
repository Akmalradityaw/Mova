<?php

/**
 * Case: Database — Migrator & Seeder (MySQL mova_db, temp migration dir)
 *
 * Tests Migrator run/idempotent/status/rollback + seed, without touching the
 * real database/migrations. Uses a temp migration directory in
 * storage/test-tmp/ with a scratch table.
 */

use Mova\Database\Blueprint;
use Mova\Database\Migrator;
use Mova\Database\QueryBuilder;
use Mova\Database\Schema;
use Mova\Tests\Runner;

$app = app_boot(false);
$conn = db_connection();
Schema::setConnection($conn);

$TMP_DIR = storage_path('test-tmp/migrator/migrations');
$TABLE = 'test_qa_migrator_1';

function migrator_tmpdir(): void
{
    global $TMP_DIR;
    recursive_rmdir(storage_path('test-tmp/migrator'));
    @mkdir($TMP_DIR, 0777, true);
}

function migrator_write_migration(string $name, string $table): void
{
    global $TMP_DIR;
    $content = <<<PHP
<?php
use Mova\Database\Blueprint;
use Mova\Database\Migration;
use Mova\Database\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('{$table}', function (Blueprint \$table) {
            \$table->id();
            \$table->string('name');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('{$table}');
    }
};
PHP;
    file_put_contents($TMP_DIR . '/' . $name . '.php', $content);
}

function migrator_cleanup(): void
{
    global $conn, $TMP_DIR, $TABLE;
    // Drop scratch table if remaining
    try {
        $migrator = new Migrator($conn, $TMP_DIR);
        $migrator->rollback(10);
    } catch (\Throwable $e) {
        // ignore
    }
    Schema::dropIfExists($TABLE);
    try {
        $conn->execute("DELETE FROM `migrations` WHERE migration LIKE 'test_qa%' OR migration LIKE '2026_zz%'");
    } catch (\Throwable $e) {
        // ignore
    }
    recursive_rmdir(storage_path('test-tmp/migrator'));
}

return [
    'migrate status: initially Pending' => function () use ($conn, $TMP_DIR, $TABLE) {
        migrator_tmpdir();
        migrator_write_migration('2026_zz_000001_migrate_qa', $TABLE);
        $migrator = new Migrator($conn, $TMP_DIR);
        $status = $migrator->status();
        Runner::assertCount(1, $status);
        Runner::assertSame('Pending', $status[0]['status']);
        Runner::assertSame('2026_zz_000001_migrate_qa.php', $status[0]['migration']);
    },

    'migrate run() executes + creates table' => function () use ($conn, $TMP_DIR, $TABLE) {
        $migrator = new Migrator($conn, $TMP_DIR);
        $ran = $migrator->run();
        Runner::assertCount(1, $ran);
        Runner::assertStringContains('2026_zz_000001_migrate_qa', $ran[0]);
        Runner::assertTrue(Schema::hasTable($TABLE));
    },

    'migrate run() idempotent — does not repeat' => function () use ($conn, $TMP_DIR, $TABLE) {
        $migrator = new Migrator($conn, $TMP_DIR);
        $ran = $migrator->run();
        Runner::assertSame([], $ran, 'already up-to-date, no new migrations');
    },

    'migrate status: after run = Migrated' => function () use ($conn, $TMP_DIR, $TABLE) {
        $migrator = new Migrator($conn, $TMP_DIR);
        $status = $migrator->status();
        Runner::assertSame('Migrated', $status[0]['status']);
    },

    'migrate rollback() executes down + drops table' => function () use ($conn, $TMP_DIR, $TABLE) {
        $migrator = new Migrator($conn, $TMP_DIR);
        $rolled = $migrator->rollback();
        Runner::assertCount(1, $rolled);
        Runner::assertFalse(Schema::hasTable($TABLE));

        $status = $migrator->status();
        Runner::assertSame('Pending', $status[0]['status']);
    },

    'seed() with anonymous seeder (temp seeder dir)' => function () use ($conn, $TMP_DIR, $TABLE) {
        // Prepare the target table first
        Schema::dropIfExists($TABLE);
        Schema::create($TABLE, function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });

        // Seeders dir follows the migrator path: {path}/../seeders
        $seederPath = dirname($TMP_DIR) . '/seeders';
        @mkdir($seederPath, 0777, true);
        $seederFile = $seederPath . '/TmpSeederTest.php';
        $seederContent = <<<PHP
<?php
return new class {
    public function run(): void
    {
        \$conn = \Mova\Database\Schema::getConnection();
        \$conn->insert("INSERT INTO `{$TABLE}` (name) VALUES ('seeded')");
    }
};
PHP;
        file_put_contents($seederFile, $seederContent);

        try {
            $migrator = new Migrator($conn, $TMP_DIR);
            $seeded = $migrator->seed('TmpSeederTest');
            Runner::assertCount(1, $seeded);
            Runner::assertSame('TmpSeederTest', $seeded[0]);

            $rows = (new QueryBuilder($conn, $TABLE))->where('name', '=', 'seeded')->get();
            Runner::assertCount(1, $rows);
        } finally {
            @unlink($seederFile);
            @rmdir($seederPath);
            Schema::dropIfExists($TABLE);
        }
    },

    'seed() with named class seeder (ProductSeeder autoload)' => function () use ($conn, $TMP_DIR, $TABLE) {
        // Use the real migration path to trigger autoload of Database\Seeders\ProductSeeder.
        // loadSeeder → require (int) → class_exists → new Database\Seeders\ProductSeeder.
        $migrator = new Migrator($conn, base_path('database/migrations'));
        $seeded = $migrator->seed('ProductSeeder');
        Runner::assertContains('ProductSeeder', $seeded);
    },

    'cleanup temp migrations + scratch' => function () use ($conn, $TMP_DIR, $TABLE) {
        migrator_cleanup();
        Runner::assertFalse(Schema::hasTable($TABLE));
        Runner::assertSame(false, is_dir(storage_path('test-tmp/migrator')));
    },
];
