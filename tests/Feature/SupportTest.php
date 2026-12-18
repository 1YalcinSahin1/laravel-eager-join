<?php

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Sineld\EagerJoin\EagerJoinServiceProvider;
use Sineld\EagerJoin\Support\SchemaCache;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Photo;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Student;

beforeEach(fn () => $this->useConnection('sqlite'));

it('keeps the schema in the configured cache store and drops it after migrations', function () {
    config(['eager-join.schema_cache.store' => 'array']);
    SchemaCache::flush();

    expect(SchemaCache::columns(DB::connection(), 'profiles'))->toBe(['id', 'bio', 'avatar', 'student_id', 'created_at', 'updated_at'])
        ->and(Cache::store('array')->has('eager-join:1:sqlite.'.DB::connection()->getDatabaseName().'.profiles'))->toBeTrue();

    event(new MigrationsEnded('up'));

    expect(Cache::store('array')->get('eager-join:version'))->toBe(2);
});

it('forgets the schema it read when a queue job or an Octane request starts', function () {
    SchemaCache::columns(DB::connection(), 'profiles');
    DB::statement('alter table profiles add column nickname varchar(255)');

    try {
        expect(SchemaCache::columns(DB::connection(), 'profiles'))->not->toContain('nickname');

        event('Illuminate\\Queue\\Events\\JobProcessing');

        expect(SchemaCache::columns(DB::connection(), 'profiles'))->toContain('nickname');
    } finally {
        DB::statement('alter table profiles drop column nickname');
        SchemaCache::forgetLocal();
    }
});

it('warms and clears the schema cache', function () {
    $this->artisan('eager-join:cache')->expectsOutputToContain('Cached the schema of')->assertSuccessful();
    $this->artisan('eager-join:cache', ['--clear' => true])->expectsOutputToContain('cleared')->assertSuccessful();
});

it('explains an eager load', function () {
    $model = Student::class;

    $this->artisan('eager-join:explain', ['model' => $model, 'relations' => ['profile', 'courses']])
        ->expectsOutputToContain('LEFT JOIN')
        ->assertSuccessful();

    $this->artisan('eager-join:explain', ['model' => Photo::class, 'relations' => ['imageable']])
        ->expectsOutputToContain('No relation can be joined.')
        ->expectsOutputToContain('separate query')
        ->assertSuccessful();

    EagerJoinServiceProvider::useGlobally(Builder::class);

    $this->artisan('eager-join:explain', ['model' => $model, 'relations' => ['profile']])
        ->expectsOutputToContain('does not use the eager join builder')
        ->assertFailed();
});

it('lists models and how they eager load', function () {
    $this->artisan('eager-join:doctor', ['--path' => dirname(__DIR__)])
        ->expectsOutputToContain('Student')
        ->assertSuccessful();

    $this->artisan('eager-join:doctor', ['--path' => '/nonexistent'])->assertSuccessful();
});
