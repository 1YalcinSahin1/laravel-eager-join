<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Exam;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Student;

/**
 * Students with relations the package must leave to stock Eloquent.
 */
class EdgeStudent extends Student
{
    protected $table = 'students';

    public function customExams(): CustomRelation
    {
        return new CustomRelation(Exam::query(), $this);
    }

    public function lazyExams(): NoQueryHasMany
    {
        return new NoQueryHasMany(Exam::query(), $this, 'exams.student_id', 'id');
    }

    public function otherConnectionProfile(): HasOne
    {
        return $this->hasOne(OtherConnectionProfile::class, 'student_id');
    }

    public function customBuilderCourses(): BelongsToMany
    {
        return $this->belongsToMany(CustomBuilderCourse::class, 'course_student', 'student_id', 'course_id');
    }
}
