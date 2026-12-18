<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Profile;

/**
 * A model whose queries read another table than its own.
 */
class ArchivedStudent extends Model
{
    protected $table = 'archived_students';

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class, 'student_id');
    }
}
