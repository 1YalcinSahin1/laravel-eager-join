<?php

namespace Sineld\EagerJoin\Planning;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use ReflectionClass;

/**
 * A copy of a query builder that throws its final state instead of running it.
 *
 * @internal
 */
final class CapturingQuery extends Builder
{
    public static function copy(Builder $query): self
    {
        $capturing = (new ReflectionClass(self::class))->newInstanceWithoutConstructor();

        foreach (get_object_vars($query) as $property => $value) {
            $capturing->{$property} = $value;
        }

        return $capturing;
    }

    public function get($columns = ['*'])
    {
        throw new CapturedQuery($this, $this->columns ?? Arr::wrap($columns));
    }
}
