<?php

namespace Tests\Support;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use RuntimeException;

/** Fail before RefreshDatabase can reset an unintended connection. */
final class TestDatabase
{
    public static function guard(Application $app): void
    {
        $connection = $app['db']->connection();
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Tests require MySQL/MariaDB. See docs/testing.md.');
        }

        $mode = getenv('LARACLOAK_TEST_MODE');
        if ($mode === 'isolated') {
            $database = $connection->getDatabaseName();
            if (! str_ends_with($database, '_test') || getenv('LARACLOAK_TEST_RESET') !== $database) {
                throw new RuntimeException('Isolated tests require an explicit *_test database and LARACLOAK_TEST_RESET matching its name.');
            }

            return;
        }

        if ($mode !== 'shared') {
            throw new RuntimeException('Select an explicit test database profile. Use php scripts/test-shared-mysql.php for the current development database.');
        }

        $fingerprint = self::fingerprint($connection);
        if (! hash_equals((string) getenv('LARACLOAK_TEST_TARGET'), $fingerprint)) {
            throw new RuntimeException('Shared test target does not match the authorized database.');
        }

        $connection->beforeExecuting(static function ($sql) use ($connection): void {
            if (! preg_match('/\A\s*(SELECT|SHOW|EXPLAIN|INSERT|UPDATE|DELETE)\b/i', $sql)) {
                throw new RuntimeException('Schema and maintenance statements are disabled in shared tests.');
            }
            if (preg_match('/\A\s*(INSERT|UPDATE|DELETE)\b/i', $sql) && ! $connection->getPdo()->inTransaction()) {
                throw new RuntimeException('Shared tests may only write within a rollback transaction.');
            }
        });
        $app['events']->listen(CommandStarting::class, static function ($event): void {
            if ($event->command !== 'db:seed') {
                throw new RuntimeException('Maintenance commands are disabled in shared tests.');
            }
        });
        RefreshDatabaseState::$migrated = true;
    }

    public static function fingerprint($connection): string
    {
        $target = $connection->selectOne('SELECT DATABASE() AS schema_name, @@server_id AS server_id, @@hostname AS server_host, @@port AS server_port');

        return hash('sha256', implode('|', (array) $target));
    }

    public static function snapshot($connection): array
    {
        $tables = $connection->select("SELECT TABLE_NAME AS table_name, ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME");
        if (! $tables || array_filter($tables, static fn ($table) => $table->engine !== 'InnoDB')) {
            throw new RuntimeException('All shared database tables must use InnoDB.');
        }
        $checksums = [];
        foreach ($tables as $table) {
            if (! preg_match('/\A[a-z0-9_]+\z/i', $table->table_name)) {
                throw new RuntimeException('Unexpected table identifier.');
            }
            $checksum = $connection->selectOne('CHECKSUM TABLE `'.$table->table_name.'` EXTENDED');
            if (! $checksum || $checksum->Checksum === null) {
                throw new RuntimeException('Could not establish database checksums.');
            }
            $checksums[$table->table_name] = $checksum->Checksum;
        }

        return $checksums;
    }
}
