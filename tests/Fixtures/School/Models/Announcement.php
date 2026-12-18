<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Announcement extends Model
{
    protected $casts = ['pinned' => 'boolean'];

    public function author(): MorphTo
    {
        return $this->morphTo();
    }
}
