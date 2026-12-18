<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A has-many that answers eager loads without querying.
 */
class NoQueryHasMany extends HasMany
{
    public function getEager()
    {
        return $this->related->newCollection();
    }
}
