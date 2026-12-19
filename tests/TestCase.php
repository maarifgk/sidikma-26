<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app['config']->get('app.env') !== 'testing') {
            throw new \RuntimeException('Pengujian dibatalkan: APP_ENV wajib testing.');
        }

        $connection = (string) $app['config']->get('database.default');
        $effectiveConnection = $app['db']->connection($connection);
        $connectionConfig = (array) $effectiveConnection->getConfig();
        $database = $effectiveConnection->getDatabaseName();

        $normalizedDatabase = str_replace('\\', '/', (string) $database);
        $approvedTestingSqlite = [
            ':memory:',
            'database/testing.sqlite',
            'database/testing-step9a.sqlite',
            'database/testing-usulan-sk-v9.sqlite',
            'database/testing-controlled.sqlite',
            'storage/testing/employee-ui.sqlite',
            str_replace('\\', '/', storage_path('testing/employee-ui.sqlite')),
        ];
        $databaseIsTestingSqlite = $connection === 'sqlite'
            && in_array($normalizedDatabase, $approvedTestingSqlite, true);

        $databaseIsDisposableMysql = $effectiveConnection->getDriverName() === 'mysql'
            && $connection === 'mysql'
            && $database === 'sidikma_test'
            && in_array($effectiveConnection->getConfig('host'), ['localhost', '127.0.0.1'], true)
            && $effectiveConnection->getConfig('unix_socket') === '/run/mysqld/mysqld.sock';

        $databaseIsDockerMysql = $effectiveConnection->getDriverName() === 'mysql'
            && $connection === 'mysql'
            && env('SIDIKMA_DOCKER_TESTING', false) === true
            && $database === 'sidikma_testing'
            && $effectiveConnection->getConfig('host') === 'db';

        $databaseIsDisposableMysql = $databaseIsDisposableMysql || $databaseIsDockerMysql;

        if (! $databaseIsTestingSqlite && ! $databaseIsDisposableMysql) {
            throw new \RuntimeException(
                'Pengujian dibatalkan: database test wajib menggunakan SQLite testing atau MySQL disposable. '
                . "Koneksi aktif: {$connection}; database: {$database}. "
                . 'Jalankan php artisan config:clear sebelum menjalankan test.',
            );
        }

        // REC-12 / RCA-003 / DEF-SK-TEST-001:
        // SQLite :memory: databases belong to one PDO. The testing fixture
        // models one logical database contract, so its named domain connection
        // must share the same Connection instance. This avoids missing tables
        // and cross-PDO writer locks. Cross-database behavior is not covered
        // by this single-database fixture.
        if ($effectiveConnection->getDriverName() !== 'sqlite' && $effectiveConnection->getDriverName() !== 'mysql') {
            throw new \RuntimeException('Pengujian dibatalkan: driver database efektif tidak diizinkan.');
        }

        $app['config']->set('database.connections.sidikma_induk', $connectionConfig);

        if ($databaseIsTestingSqlite || $databaseIsDisposableMysql) {
            $default = $app['db']->connection($connection);
            $app['db']->purge('sidikma_induk');
            $app['db']->extend('sidikma_induk', static function () use ($default) {
                return $default;
            });
            $app['db']->connection('sidikma_induk');
        } else {
            $app['db']->purge('sidikma_induk');
            $app['db']->connection('sidikma_induk');
        }

        return $app;
    }

    /**
     * Rebind the named domain connection to the current single-database PDO.
     */
    protected function rebindNamedTestPdo()
    {
        if (in_array(config('database.default'), ['sqlite', 'mysql'], true)) {
            $database = $this->app['db'];
            $default = $database->connection(config('database.default'));
            $connections = $database->getConnections();

            if (isset($connections['sidikma_induk'])
                && $connections['sidikma_induk'] !== $default) {
                $database->purge('sidikma_induk');
            }

            $database->extend('sidikma_induk', static function () use ($default) {
                return $default;
            });
            $database->connection('sidikma_induk');
        }
    }

    /**
     * Keep one transaction boundary for the single-database fixture PDO.
     */
    protected function connectionsToTransact()
    {
        return [(string) config('database.default')];
    }

    /**
     * Run the audited non-attendance fixture, then rebind the named connection.
     */
    protected function migrateDatabases()
    {
        $this->artisan('migrate:fresh', $this->migrateFreshUsing());

        if (in_array(config('database.default'), ['sqlite', 'mysql'], true)) {
            $this->rebindNamedTestPdo();
        }
    }

    /**
     * Keep controlled repair tests on the audited, non-attendance fixture.
     */
    protected function migrateFreshUsing()
    {
        $seeder = $this->seeder();

        $options = [
            '--drop-views' => $this->shouldDropViews(),
            '--drop-types' => $this->shouldDropTypes(),
        ];

        if ($seeder) {
            $options['--seeder'] = $seeder;
        } else {
            $options['--seed'] = $this->shouldSeed();
        }

        if (in_array(config('database.default'), ['sqlite', 'mysql'], true)
            && ! env('SIDIKMA_TARGETED_FULL_SCHEMA', false)) {
            $migrationPath = env('SIDIKMA_BROWSER_TESTING', false) === true
                ? base_path('storage/testing/REC-18F-browser-migrations')
                : (env('SIDIKMA_DOCKER_TESTING', false) === true
                    ? base_path('storage/testing/REC-18F-mysql-migrations')
                    : database_path('rec11-employee-migrations-20261213'));

            $options['--path'] = [$migrationPath];
            $options['--realpath'] = true;
        }

        return $options;
    }
}
