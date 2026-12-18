<?php

use Sineld\EagerJoin\Tests\Helpers;
use Sineld\EagerJoin\Tests\Scenarios\Scenario;
use Sineld\EagerJoin\Tests\Scenarios\Scenarios;

dataset('scenarios', fn () => array_map(fn (Scenario $scenario) => [$scenario], Scenarios::all()));

it('loads exactly what stock Eloquent loads', function (Scenario $scenario, string $connection) {
    $this->useConnection($connection);

    [$stock] = Helpers::recordQueries(fn () => $scenario->execute(false));
    $scenario->execute(true); // warm the schema cache, its queries are not part of the result
    [$joined, $queries] = Helpers::recordQueries(fn () => $scenario->execute(true));

    expect(Helpers::normalize($joined, $scenario->ordered))->toBe(Helpers::normalize($stock, $scenario->ordered))
        ->and($queries)->toHaveCount($scenario->queries);

    $explained = $scenario->builder()?->explainJoins() ?? ['joins' => [], 'fallbacks' => []];

    expect($explained['joins'])->toBe($scenario->joins)
        ->and(array_keys($explained['fallbacks']))->toBe($scenario->fallbacks);
})->with('scenarios')->with('connections');
