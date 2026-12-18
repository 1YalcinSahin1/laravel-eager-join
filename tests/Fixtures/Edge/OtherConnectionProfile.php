<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Sineld\EagerJoin\Tests\Fixtures\School\Models\Profile;

class OtherConnectionProfile extends Profile
{
    protected $connection = 'sqlite_other';

    protected $table = 'profiles';
}
