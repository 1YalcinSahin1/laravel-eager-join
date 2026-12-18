<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School\Models;

/**
 * An exam that always eager loads its student (Eloquent's $with property).
 */
class ExamWithStudent extends Exam
{
    protected $table = 'exams';

    protected $with = ['student'];
}
