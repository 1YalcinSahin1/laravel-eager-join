<?php

namespace Sineld\EagerJoin\Tests\Scenarios;

use Illuminate\Database\Eloquent\Builder;

final class Scenario
{
    /**
     * @param  string  $usage  the code a user writes; tests, docs and benchmarks run exactly this
     * @param  int  $queries  queries the package runs (stock Eloquent count is measured)
     * @param  array<string, string>  $joins  expected relation path => join type
     * @param  array<int, string>  $fallbacks  relation paths expected to load with a separate query
     * @param  array<int, string>  $models  model class basenames shown in the documentation
     * @param  bool  $ordered  related rows have a defined order, so it is compared too
     */
    public function __construct(
        public readonly string $id,
        public readonly string $slug,
        public readonly string $title,
        public readonly string $usage,
        public readonly int $queries = 1,
        public readonly array $joins = [],
        public readonly array $fallbacks = [],
        public readonly array $models = [],
        public readonly ?string $blog = null,
        public readonly string $notes = '',
        public readonly bool $ordered = false,
    ) {}

    /**
     * Run the usage code with the package on or off.
     */
    public function execute(bool $join): mixed
    {
        config(['eager-join.enabled' => $join]);

        return self::evaluate($this->usage);
    }

    /**
     * The usage code without its terminal call, when it ends with one.
     */
    public function builder(): ?Builder
    {
        if (! preg_match('/^(.*)->(get|first|paginate|simplePaginate|cursorPaginate|sole)\([^()]*\)$/s', $this->usage, $match)) {
            return null;
        }

        return self::evaluate($match[1]);
    }

    private static function evaluate(string $code): mixed
    {
        return eval('namespace Sineld\EagerJoin\Tests\Fixtures\School\Models; use Illuminate\Database\Eloquent\Relations\MorphTo; return '.$code.';');
    }
}
