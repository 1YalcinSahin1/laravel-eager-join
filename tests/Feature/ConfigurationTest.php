<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Sineld\EagerJoin\Events\RelationNotJoined;
use Sineld\EagerJoin\Exceptions\RelationNotJoinedException;
use Sineld\EagerJoin\Tests\Fixtures\Edge\ConfiguredStudent;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Classroom;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Photo;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Student;
use Sineld\EagerJoin\Tests\Helpers;

beforeEach(fn () => $this->useConnection('sqlite'));

function queryCount(Closure $query): int
{
    return count(Helpers::recordQueries(fn () => $query()->get())[1]);
}

it('loads a relation separately when asked per query', function () {
    $query = fn () => Student::with(['exams', 'profile'])->joinEager(['exams' => false]);

    config(['eager-join.enabled' => false]);
    $stock = Helpers::normalize(Student::with(['exams', 'profile'])->get(), false);
    config(['eager-join.enabled' => true]);

    expect(Helpers::normalize($query()->get(), false))->toBe($stock)
        ->and(queryCount($query))->toBe(2)
        ->and($query()->explainJoins()['fallbacks'])->toBe(['exams' => 'it is loaded separately as asked']);
});

it('reads join types per relation from the model', function () {
    expect(ConfiguredStudent::with(['exams', 'profile'])->explainJoins())
        ->joins->toBe(['profile' => 'inner'])
        ->fallbacks->toBe(['exams' => 'it is loaded separately as asked'])
        ->and(ConfiguredStudent::with(['exams', 'profile'])->joinEager(['exams' => 'left'])->explainJoins()['joins'])
        ->toBe(['exams' => 'left', 'profile' => 'inner']);
});

it('joins only on the configured connections', function () {
    config(['eager-join.connections' => ['elsewhere']]);
    expect(queryCount(fn () => Student::with('exams')))->toBe(2);

    config(['eager-join.connections' => [DB::getDefaultConnection()]]);
    Student::with('exams')->get(); // read the schema
    expect(queryCount(fn () => Student::with('exams')))->toBe(1);
});

it('dispatches an event for every relation it does not join', function () {
    Event::fake([RelationNotJoined::class]);

    Photo::with('imageable')->get();
    Student::with('exams')->joinEager(['exams' => false])->get();

    Event::assertDispatched(fn (RelationNotJoined $event) => $event->model === Photo::class && $event->path === 'imageable' && ! $event->expected);
    Event::assertDispatched(fn (RelationNotJoined $event) => $event->model === Student::class && $event->path === 'exams' && $event->expected);
});

it('throws in strict mode only for fallbacks configuration did not ask for', function () {
    config(['eager-join.strict' => true, 'eager-join.parent_wrap' => 'never']);

    expect(Student::with('exams')->joinEager(['exams' => false])->get())->not->toBeEmpty()
        ->and(Student::with('exams')->limit(2)->get())->toHaveCount(2)
        ->and(fn () => Photo::with('imageable')->get())->toThrow(RelationNotJoinedException::class,
            'Eager loads of ['.Photo::class.'] could not be joined: [imageable] its morph types are unknown; list them in morph_to.types or name them with morphWith() or constrain().')
        ->and(fn () => Student::with('exams')->lockForUpdate()->get())->toThrow(RelationNotJoinedException::class, '[*] the parent query locks its rows');
});

it('keeps relations in eager load order when only some are joined', function (Closure $query) {
    $stock = json_encode($query()->withoutJoins()->get());

    // Compared as JSON: the order of the relations is part of the result.
    expect(json_encode($query()->get()))->toBe($stock);
})->with([
    'top level' => [fn () => Student::with(['exams', 'profile'])->joinEager(['exams' => false])->orderBy('id')],
    'nested' => [fn () => Classroom::with(['students.exams', 'students.profile'])->joinEager(['students.exams' => false])->orderBy('id')],
]);
