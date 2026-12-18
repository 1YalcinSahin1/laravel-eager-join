<?php

namespace Sineld\EagerJoin\Planning;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Knows how each Eloquent relation type is matched to its parent.
 *
 * @internal
 */
final class RelationKind
{
    /**
     * The config key of the relation type, or null when it cannot be joined.
     */
    public static function of(Relation $relation): ?string
    {
        return match (true) {
            $relation instanceof MorphTo => 'morph_to',
            $relation instanceof BelongsTo => 'belongs_to',
            $relation instanceof MorphToMany => 'morph_to_many',
            $relation instanceof BelongsToMany => 'belongs_to_many',
            $relation instanceof HasOneOrManyThrough => 'has_through',
            self::isOneOfMany($relation) => 'has_one_of_many',
            $relation instanceof MorphOne => 'morph_one',
            $relation instanceof MorphMany => 'morph_many',
            $relation instanceof HasOne => 'has_one',
            $relation instanceof HasMany => 'has_many',
            default => null,
        };
    }

    /**
     * The column of the related query and the parent attribute that must be equal.
     *
     * @return array{0: string, 1: string}
     */
    public static function keys(Relation $relation): array
    {
        return match (true) {
            $relation instanceof BelongsTo => [$relation->getOwnerKeyName(), $relation->getForeignKeyName()],
            $relation instanceof BelongsToMany => ['pivot_'.$relation->getForeignPivotKeyName(), $relation->getParentKeyName()],
            $relation instanceof HasOneOrManyThrough => ['laravel_through_key', $relation->getLocalKeyName()],
            default => [$relation->getForeignKeyName(), $relation->getLocalKeyName()],
        };
    }

    /**
     * Whether a parent row may meet more than one related row.
     */
    public static function multiplies(Relation $relation): bool
    {
        if ($relation instanceof BelongsTo) {
            return $relation->getOwnerKeyName() !== $relation->getRelated()->getKeyName();
        }

        return ! self::isOneOfMany($relation);
    }

    /**
     * Whether the relation loads a collection.
     */
    public static function toMany(Relation $relation): bool
    {
        return $relation instanceof HasMany
            || $relation instanceof MorphMany
            || $relation instanceof BelongsToMany
            || $relation instanceof HasManyThrough;
    }

    private static function isOneOfMany(Relation $relation): bool
    {
        return method_exists($relation, 'isOneOfMany') && $relation->isOneOfMany();
    }
}
