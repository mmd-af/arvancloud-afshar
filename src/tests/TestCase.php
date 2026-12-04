<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    private static bool $databaseInitialized = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureTestingDatabaseExists();
        $this->propagateTestingEnvironmentToChildProcesses();

        if (!self::$databaseInitialized) {
            Artisan::call('migrate:fresh', ['--force' => true]);
            self::$databaseInitialized = true;
        }

        $this->truncateAllDomainTables();
    }

    private function ensureTestingDatabaseExists(): void
    {
        if (self::$databaseInitialized) {
            return;
        }

        $connection = config('database.default');

        if ($connection !== 'pgsql') {
            throw new RuntimeException("Tests must run on pgsql, got [{$connection}].");
        }

        $config = config('database.connections.pgsql');
        $database = (string)($config['database'] ?? '');

        if (!str_ends_with($database, '_testing')) {
            throw new RuntimeException("Refusing to run tests on non-testing database [{$database}].");
        }

        $host = (string)($config['host'] ?? '127.0.0.1');
        $port = (string)($config['port'] ?? '5432');
        $username = (string)($config['username'] ?? 'postgres');
        $password = (string)($config['password'] ?? '');

        $pdo = new PDO(
            "pgsql:host={$host};port={$port};dbname=postgres",
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );

        $stmt = $pdo->prepare('SELECT 1 FROM pg_database WHERE datname = :name');
        $stmt->execute(['name' => $database]);

        if ($stmt->fetchColumn() === false) {
            $quoted = '"' . str_replace('"', '""', $database) . '"';
            $pdo->exec("CREATE DATABASE {$quoted}");
        }
    }

    private function propagateTestingEnvironmentToChildProcesses(): void
    {
        $database = (string)config('database.connections.pgsql.database');

        foreach ([
                     'APP_ENV' => 'testing',
                     'DB_CONNECTION' => 'pgsql',
                     'DB_DATABASE' => $database,
                     'CACHE_STORE' => 'array',
                     'QUEUE_CONNECTION' => 'sync',
                     'SESSION_DRIVER' => 'array',
                 ] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    private function truncateAllDomainTables(): void
    {
        DB::statement(
            'TRUNCATE TABLE request_events, capacity_request_items, capacity_requests, customer_limits, capacities, resource_types, regions, customers RESTART IDENTITY CASCADE'
        );
    }
}
