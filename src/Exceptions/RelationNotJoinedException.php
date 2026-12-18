<?php

namespace Sineld\EagerJoin\Exceptions;

use RuntimeException;

/**
 * Thrown in strict mode when an eager load falls back to a separate query that configuration did not ask for.
 */
final class RelationNotJoinedException extends RuntimeException
{
    /**
     * @param  array<string, string>  $reasons  path => reason
     */
    public function __construct(public readonly string $model, public readonly array $reasons)
    {
        $lines = array_map(fn (string $path, string $reason) => "[{$path}] {$reason}", array_keys($reasons), $reasons);

        parent::__construct("Eager loads of [{$model}] could not be joined: ".implode('; ', $lines).'.');
    }
}
