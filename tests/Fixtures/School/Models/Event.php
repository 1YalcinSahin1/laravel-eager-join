<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Event extends Model
{
    public function students(): MorphToMany
    {
        return $this->morphedByMany(Student::class, 'participant', 'attendees');
    }

    public function teachers(): MorphToMany
    {
        return $this->morphedByMany(Teacher::class, 'participant', 'attendees');
    }
}
