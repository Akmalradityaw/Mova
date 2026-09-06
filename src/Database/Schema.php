<?php

namespace Mova\Database;

class Schema
{
    protected static ?Connection $connection = null;

    public static function setConnection(Connection $connection): void
    {
        static::$connection = $connection;
    }

    public static function getConnection(): Connection
    {
        if (!static::$connection) {
            try {
                static::$connection = app('db');
            } catch (\Throwable) {
                throw new \RuntimeException('Database connection not set.');
            }
        }
        return static::$connection;
    }

    public static function create(string $table, callable $callback): void
    {
        $blueprint = new Blueprint($table, static::getConnection()->getDriver());
        $callback($blueprint);

        $sql = $blueprint->toSql();
        static::getConnection()->execute($sql);
    }

    public static function dropIfExists(string $table): void
    {
        $sql = "DROP TABLE IF EXISTS `{$table}`";
        static::getConnection()->execute($sql);
    }

    public static function hasTable(string $table): bool
    {
        $connection = static::getConnection();
        $driver = $connection->getDriver();

        try {
            if ($driver === 'sqlite') {
                $result = $connection->fetch(
                    "SELECT name FROM sqlite_master WHERE type='table' AND name=?",
                    [$table]
                );
            } else {
                $database = $connection->fetch("SELECT DATABASE()");
                $name = $database['DATABASE()'] ?? null;
                $result = $connection->fetch(
                    "SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA=? AND TABLE_NAME=?",
                    [$name, $table]
                );
            }
            return $result !== null;
        } catch (\Throwable) {
            return false;
        }
    }
}