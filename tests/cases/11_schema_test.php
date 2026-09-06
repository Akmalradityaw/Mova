<?php

/**
 * Case: Database — Schema & Blueprint (MySQL mova_db, scratch table)
 *
 * Tests Schema create/hasTable/dropIfExists + Blueprint types.
 * All tables use the test_qa_ prefix and are always cleaned up.
 */

use Mova\Database\Blueprint;
use Mova\Database\Connection;
use Mova\Database\Schema;
use Mova\Tests\Runner;

$app = app_boot(false);
$conn = db_connection();
Schema::setConnection($conn);

return [
    'app("db") available (DatabaseServiceProvider)' => function () use ($app) {
        Runner::assertInstanceOf(Connection::class, app('db'));
    },

    'Schema::create creates table' => function () {
        $table = 'test_qa_schema_1';
        Schema::dropIfExists($table);
        Schema::create($table, function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });
        Runner::assertTrue(Schema::hasTable($table));
        Schema::dropIfExists($table);
        Runner::assertFalse(Schema::hasTable($table));
    },

    'Blueprint generates correct SQL' => function () {
        $blueprint = new Blueprint('test_qa_blueprint');
        $blueprint->id();
        $blueprint->string('name', 100);
        $sql = $blueprint->toSql();

        Runner::assertStringContains('CREATE TABLE `test_qa_blueprint`', $sql);
        Runner::assertStringContains('`id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY', $sql);
        Runner::assertStringContains('`name` VARCHAR(100) NOT NULL', $sql);
    },

    'Blueprint complete column types' => function () {
        $blueprint = new Blueprint('test_qa_cols');
        $blueprint->text('body');
        $blueprint->integer('qty');
        $blueprint->bigInteger('big');
        $blueprint->boolean('active');
        $blueprint->datetime('at');
        $blueprint->date('d');
        $blueprint->decimal('price', 10, 2);
        $sql = $blueprint->toSql();

        foreach (['TEXT NOT NULL', 'INT NOT NULL', 'BIGINT NOT NULL', 'TINYINT(1) NOT NULL DEFAULT 0', 'DATETIME NOT NULL', 'DATE NOT NULL', 'DECIMAL(10, 2) NOT NULL'] as $fragment) {
            Runner::assertStringContains($fragment, $sql);
        }
    },

    'Blueprint unique() + nullable() modifier' => function () {
        $blueprint = new Blueprint('test_qa_mods');
        $blueprint->string('email')->unique();
        $blueprint->string('bio')->nullable();
        $sql = $blueprint->toSql();

        Runner::assertStringContains('UNIQUE KEY `email_unique`', $sql);
        Runner::assertStringContains('`bio` VARCHAR(255) NULL', $sql);
    },

    'Schema::create + insert via PDO directly' => function () use ($conn) {
        $table = 'test_qa_schema_2';
        Schema::dropIfExists($table);
        Schema::create($table, function (Blueprint $t) {
            $t->id();
            $t->string('label');
        });

        $conn->insert("INSERT INTO `{$table}` (label) VALUES (?)", ['row1']);

        $row = $conn->fetch("SELECT * FROM `{$table}` WHERE label = ?", ['row1']);
        Runner::assertNotNull($row);
        Runner::assertSame('row1', $row['label']);

        Schema::dropIfExists($table);
    },

    'Schema::hasTable false for non-existent table' => function () {
        Runner::assertFalse(Schema::hasTable('test_qa_tidak_ada_xyz'));
    },

    'Connection driver matches configured default' => function () use ($conn) {
        Runner::assertSame(config('database.default'), $conn->getDriver());
        Runner::assertInstanceOf(\PDO::class, $conn->getPdo());
    },
];
