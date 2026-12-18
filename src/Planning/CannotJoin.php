<?php

namespace Sineld\EagerJoin\Planning;

use RuntimeException;

/**
 * Raised while planning when a relation has to fall back to a separate query.
 *
 * @internal
 */
final class CannotJoin extends RuntimeException
{
    /**
     * @param  bool  $configured  whether configuration asked for the separate query
     */
    public function __construct(string $reason, public readonly bool $configured = false)
    {
        parent::__construct($reason);
    }
}
