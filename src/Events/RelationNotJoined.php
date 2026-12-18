<?php

namespace Sineld\EagerJoin\Events;

/**
 * An eager load of a query was loaded with a separate query instead of a join.
 */
final class RelationNotJoined
{
    /**
     * @param  string  $model  the model class of the query
     * @param  string  $path  the eager load path, or * for every eager load of the query
     * @param  bool  $expected  whether configuration asked for it (joinEager(false), disabled types, limits)
     */
    public function __construct(
        public readonly string $model,
        public readonly string $path,
        public readonly string $reason,
        public readonly bool $expected,
    ) {}
}
