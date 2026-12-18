<?php

namespace Sineld\EagerJoin\Tests;

use Illuminate\Database\Eloquent\Builder;
use Orchestra\Testbench\TestCase as Orchestra;
use Sineld\EagerJoin\EagerJoinServiceProvider;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Announcement;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Principal;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Teacher;
use Sineld\EagerJoin\Tests\Fixtures\School\School;
use Sineld\EagerJoin\Tests\Fixtures\School\SchoolSchema;
use Sineld\EagerJoin\Tests\Fixtures\School\SchoolSeeder;

abstract class TestCase extends Orchestra
{
    /** @var array<string, bool> connections seeded by this process */
    private static array $seeded = [];

    /**
     * Connections the suite runs against: EAGER_JOIN_TEST_CONNECTIONS=sqlite,mysql,pgsql
     *
     * @return array<int, string>
     */
    public static function connections(): array
    {
        return explode(',', getenv('EAGER_JOIN_TEST_CONNECTIONS') ?: 'sqlite');
    }

    protected function getPackageProviders($app): array
    {
        return [EagerJoinServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'eager-join.enabled' => true,
            'eager-join.mode' => 'global',
            'eager-join.morph_to.types' => [
                Announcement::class => ['author' => [Teacher::class, Principal::class]],
            ],
            ...self::databaseConfig('test'),
        ]);
    }

    /**
     * Connections to the local test or benchmark databases.
     *
     * @return array<string, mixed>
     */
    public static function databaseConfig(string $purpose): array
    {
        return [
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => self::sqlitePath($purpose),
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.connections.sqlite_other' => [
                'driver' => 'sqlite',
                'database' => self::sqlitePath($purpose),
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.connections.mysql' => [
                'driver' => 'mysql',
                'host' => getenv('EAGER_JOIN_MYSQL_HOST') ?: '127.0.0.1',
                'port' => getenv('EAGER_JOIN_MYSQL_PORT') ?: '3306',
                'database' => "eager_join_{$purpose}",
                'username' => getenv('EAGER_JOIN_MYSQL_USERNAME') ?: 'root',
                'password' => getenv('EAGER_JOIN_MYSQL_PASSWORD') ?: '',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => true,
            ],
            'database.connections.pgsql' => [
                'driver' => 'pgsql',
                'host' => getenv('EAGER_JOIN_PGSQL_HOST') ?: '127.0.0.1',
                'port' => getenv('EAGER_JOIN_PGSQL_PORT') ?: '5432',
                'database' => "eager_join_{$purpose}",
                'username' => getenv('EAGER_JOIN_PGSQL_USERNAME') ?: 'postgres',
                'password' => getenv('EAGER_JOIN_PGSQL_PASSWORD') ?: '',
                'charset' => 'utf8',
                'prefix' => '',
                'search_path' => 'public',
            ],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        School::register();
    }

    protected function tearDown(): void
    {
        // Model::$builder is process-wide static state; reset it between tests.
        EagerJoinServiceProvider::useGlobally(Builder::class);

        parent::tearDown();
    }

    /**
     * Point the models at a connection holding the seeded school data.
     */
    protected function useConnection(string $connection): void
    {
        config(['database.default' => $connection]);

        if (! isset(self::$seeded[$connection])) {
            if ($connection === 'sqlite') {
                self::touchSqlite('test');
            }

            SchoolSchema::create($connection);
            SchoolSeeder::run(1, $connection);
            self::$seeded[$connection] = true;
        }
    }

    public static function touchSqlite(string $purpose): void
    {
        if (! file_exists(self::sqlitePath($purpose))) {
            @mkdir(dirname(self::sqlitePath($purpose)), 0777, true);
            touch(self::sqlitePath($purpose));
        }
    }

    private static function sqlitePath(string $purpose = 'test'): string
    {
        return dirname(__DIR__)."/build/{$purpose}.sqlite";
    }
}
