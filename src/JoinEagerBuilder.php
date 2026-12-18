<?php

namespace Sineld\EagerJoin;

use Illuminate\Database\Eloquent\Builder;
use Sineld\EagerJoin\Concerns\JoinsEagerLoads;

/**
 * @template TModel of \Illuminate\Database\Eloquent\Model
 *
 * @extends Builder<TModel>
 */
class JoinEagerBuilder extends Builder
{
    use JoinsEagerLoads;
}
