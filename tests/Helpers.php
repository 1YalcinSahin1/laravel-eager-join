<?php

namespace Sineld\EagerJoin\Tests;

use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\DB;

final class Helpers
{
    /**
     * @return array{0: mixed, 1: array<int, string>} the result and the SQL of the queries it ran
     */
    public static function recordQueries(Closure $callback): array
    {
        $connection = DB::connection();
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            $result = $callback();
        } finally {
            $connection->disableQueryLog();
        }

        return [$result, array_column($connection->getQueryLog(), 'query')];
    }

    /**
     * The result as an array; lists of related models are sorted unless their order is defined.
     */
    public static function normalize(mixed $result, bool $ordered): array
    {
        return self::canonical($result instanceof Arrayable ? $result->toArray() : (array) $result, $ordered, 0);
    }

    private static function canonical(array $value, bool $ordered, int $depth): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = self::canonical($item, $ordered, $depth + 1);
            }
        }

        if (! $ordered && $depth > 0 && array_is_list($value)) {
            usort($value, fn ($a, $b) => strcmp(json_encode($a), json_encode($b)));
        }

        return $value;
    }
}
