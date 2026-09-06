<?php

use Mova\Database\Migration;
use Mova\Database\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skip on fresh installs: create_users_table already includes role.
        if ($this->hasColumn('users', 'role')) {
            return;
        }

        // Unquoted identifiers: valid on MySQL, SQLite and PostgreSQL.
        Schema::getConnection()->execute('ALTER TABLE users ADD COLUMN role VARCHAR(255) NULL');
    }

    public function down(): void
    {
        if (!$this->hasColumn('users', 'role')) {
            return;
        }

        if (Schema::getConnection()->getDriver() === 'sqlite') {
            // Old SQLite versions cannot DROP COLUMN; fresh installs
            // recreate the table from the base migration instead.
            return;
        }

        Schema::getConnection()->execute('ALTER TABLE users DROP COLUMN role');
    }

    protected function hasColumn(string $table, string $column): bool
    {
        try {
            Schema::getConnection()->fetch("SELECT {$column} FROM {$table} LIMIT 1");

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
};
