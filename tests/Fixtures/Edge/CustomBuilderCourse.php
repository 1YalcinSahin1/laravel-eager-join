<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Sineld\EagerJoin\Tests\Fixtures\School\Models\Course;

class CustomBuilderCourse extends Course
{
    protected $table = 'courses';

    protected function newBaseQueryBuilder()
    {
        $connection = $this->getConnection();

        return new CustomQueryBuilder($connection, $connection->getQueryGrammar(), $connection->getPostProcessor());
    }
}
