<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Sineld\EagerJoin\Tests\Fixtures\School\Models\Announcement;

class EdgeAnnouncement extends Announcement
{
    protected $table = 'announcements';

    /**
     * Matched on a string column of the owner, which PostgreSQL does not compare with the integer morph id.
     */
    public function authorByName(): MorphTo
    {
        return $this->morphTo('author', 'author_type', 'author_id', 'name');
    }
}
