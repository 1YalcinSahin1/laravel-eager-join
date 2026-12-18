<?php

namespace Sineld\EagerJoin\Planning;

use Illuminate\Database\Query\Builder;
use RuntimeException;

/**
 * @internal
 */
final class CapturedQuery extends RuntimeException
{
    /**
     * @param  array<int, mixed>  $columns  the columns the query would have selected
     */
    public function __construct(public readonly Builder $query, public readonly array $columns)
    {
        parent::__construct('Captured an eager load query.');
    }
}
