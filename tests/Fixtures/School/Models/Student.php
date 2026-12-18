<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Student extends Model
{
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'mentor_id');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function profileOrDefault(): HasOne
    {
        return $this->hasOne(Profile::class)->withDefault(['bio' => 'No profile yet']);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function latestExam(): HasOne
    {
        return $this->hasOne(Exam::class)->latestOfMany('taken_at');
    }

    public function firstExam(): HasOne
    {
        return $this->hasOne(Exam::class)->oldestOfMany('taken_at');
    }

    public function bestExam(): HasOne
    {
        return $this->hasOne(Exam::class)->ofMany('score', 'max');
    }

    public function latestExamViaOne(): HasOne
    {
        return $this->exams()->one()->latestOfMany('taken_at');
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class);
    }

    public function enrollments(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)
            ->withPivot('grade', 'enrolled_at')
            ->withTimestamps()
            ->as('enrollment');
    }

    public function enrollmentsWithModel(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)
            ->using(Enrollment::class)
            ->withPivot('grade', 'enrolled_at');
    }

    public function gradedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)
            ->withPivot('grade')
            ->wherePivotNotNull('grade')
            ->orderByPivot('grade', 'desc');
    }

    public function events(): MorphToMany
    {
        return $this->morphToMany(Event::class, 'participant', 'attendees');
    }

    public function photo(): MorphOne
    {
        return $this->morphOne(Photo::class, 'imageable');
    }
}
