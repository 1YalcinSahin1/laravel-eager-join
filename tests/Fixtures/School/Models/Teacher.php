<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Teacher extends Model
{
    public function announcements(): MorphMany
    {
        return $this->morphMany(Announcement::class, 'author');
    }

    public function pinnedAnnouncements(): MorphMany
    {
        return $this->morphMany(Announcement::class, 'author')->withAttributes(['pinned' => true]);
    }

    public function latestAnnouncement(): MorphOne
    {
        return $this->morphOne(Announcement::class, 'author')->latestOfMany();
    }

    public function photo(): MorphOne
    {
        return $this->morphOne(Photo::class, 'imageable');
    }

    public function events(): MorphToMany
    {
        return $this->morphToMany(Event::class, 'participant', 'attendees');
    }
}
