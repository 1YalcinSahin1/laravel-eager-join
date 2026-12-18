<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Sineld\EagerJoin\Tests\Fixtures\School\Models\Student;

/**
 * A model that sets the join of each of its relations.
 */
class ConfiguredStudent extends Student
{
    protected $table = 'students';

    protected array $eagerJoin = ['exams' => false, 'profile' => 'inner'];

    public function getForeignKey(): string
    {
        return 'student_id';
    }
}
