<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Principal extends Model
{
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function office(): HasOne
    {
        return $this->hasOne(Office::class);
    }

    public function announcements(): MorphMany
    {
        return $this->morphMany(Announcement::class, 'author');
    }

    public function photo(): MorphOne
    {
        return $this->morphOne(Photo::class, 'imageable');
    }
}
