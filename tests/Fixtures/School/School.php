<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School;

use Illuminate\Database\Eloquent\Relations\Relation;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Classroom;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Principal;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Student;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Teacher;

final class School
{
    /**
     * Morph aliases and the dynamic relation of the reference domain.
     */
    public static function register(): void
    {
        Relation::morphMap([
            'student' => Student::class,
            'teacher' => Teacher::class,
            'principal' => Principal::class,
        ]);

        Student::resolveRelationUsing('homeroom', fn (Student $student) => $student->belongsTo(Classroom::class, 'classroom_id'));
    }
}
