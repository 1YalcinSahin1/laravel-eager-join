<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class Enrollment extends Pivot
{
    protected $table = 'course_student';

    protected $casts = ['enrolled_at' => 'datetime'];
}
