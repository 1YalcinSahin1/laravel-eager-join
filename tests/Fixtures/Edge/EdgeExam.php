<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Exam;

class EdgeExam extends Exam
{
    protected $table = 'exams';

    /**
     * Matched on a column that is not the key.
     */
    public function sameScore(): HasMany
    {
        return $this->hasMany(EdgeExam::class, 'score', 'score');
    }

    /**
     * A NOT NULL column without a foreign key constraint.
     */
    public function scoreTwin(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'score');
    }
}
