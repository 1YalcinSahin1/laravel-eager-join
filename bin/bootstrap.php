<?php

use Orchestra\Testbench\Foundation\Application;
use Sineld\EagerJoin\EagerJoinServiceProvider;
use Sineld\EagerJoin\Tests\Fixtures\Edge\EdgeStudent;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Announcement;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Principal;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Teacher;
use Sineld\EagerJoin\Tests\Fixtures\School\School;
use Sineld\EagerJoin\Tests\TestCase;

require dirname(__DIR__).'/vendor/autoload.php';

/**
 * A Laravel application with the package and the school domain, outside of PHPUnit.
 */
function eagerJoinApplication(string $purpose, string $connection): Illuminate\Foundation\Application
{
    $app = Application::create(options: ['extra' => ['providers' => [EagerJoinServiceProvider::class], 'dont-discover' => ['*']]]);

    $app['config']->set([
        ...TestCase::databaseConfig($purpose),
        'database.default' => $connection,
        'eager-join.mode' => 'global',
        'eager-join.morph_to.types' => [Announcement::class => ['author' => [Teacher::class, Principal::class]]],
    ]);

    TestCase::touchSqlite($purpose);
    EagerJoinServiceProvider::useGlobally();
    School::register();
    class_exists(EdgeStudent::class);

    return $app;
}
