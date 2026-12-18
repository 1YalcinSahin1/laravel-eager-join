<?php

namespace Sineld\EagerJoin\Concerns;

use Sineld\EagerJoin\JoinEagerBuilder;

/**
 * Opt a single model (or a shared base model) into the join builder.
 */
trait EagerLoadsWithJoins
{
    public function newEloquentBuilder($query)
    {
        return new JoinEagerBuilder($query);
    }
}
