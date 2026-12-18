<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class School extends Model
{
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    public function principal(): HasOne
    {
        return $this->hasOne(Principal::class);
    }

    public function principalOffice(): HasOneThrough
    {
        return $this->hasOneThrough(Office::class, Principal::class);
    }

    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Classroom::class);
    }

    public function studentsViaThrough(): HasManyThrough
    {
        return $this->through('classrooms')->has('students');
    }
}
