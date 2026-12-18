<?php

namespace Sineld\EagerJoin\Planning;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Events\StatementPrepared;
use PDO;
use PDOStatement;

/**
 * Splits the rows of a joined query into parent models and their eager loaded relations.
 *
 * @internal
 */
final class Hydrator
{
    /** Whether the next prepared statement is the joined query's. */
    private static bool $capturing = false;

    private static ?PDOStatement $statement = null;

    public function __construct(private readonly EloquentBuilder $builder, private readonly JoinPlan $plan) {}

    /**
     * Keep the joined query's statement, so that its rows after the first can be read as lists.
     */
    public static function statementPrepared(StatementPrepared $event): void
    {
        if (self::$capturing) {
            self::$capturing = false;
            self::$statement = $event->statement;
        }
    }

    /**
     * @return array<int, Model>
     */
    public function models(): array
    {
        $parents = [];
        $baseNames = null;
        $numeric = false;
        self::$capturing = true;
        self::$statement = null;

        try {
            // Rows are read one at a time: a joined row repeats its parent's columns, so holding them all costs memory.
            foreach ($this->plan->query->cursor() as $i => $row) {
                $values = $numeric ? $row : array_values((array) $row);

                if ($baseNames === null) {
                    // Names come from the first row; the rest are read as lists, without building their keys
                    // (unless a repeated column name, which a keyed row keeps once, would shift the positions).
                    if (self::$statement?->columnCount() === count($values)) {
                        self::$statement->setFetchMode(PDO::FETCH_NUM);
                        $numeric = true;
                    }

                    $baseLength = count($values) - $this->plan->width();
                    $baseNames = array_slice(array_keys((array) $row), 0, $this->plan->wrapped ? $baseLength - 1 : $baseLength);
                    $baseCount = count($baseNames);
                    // A wrapped parent query numbers its rows: the same key may come back on several rows (joins).
                    $keyIndex = match (true) {
                        $this->plan->wrapped => $baseLength - 1,
                        $this->plan->keyName === null => null,
                        default => $this->lastIndex($baseNames, $this->plan->keyName),
                    };

                    $this->assignOffsets($baseLength, $baseNames);
                }

                $parents[$keyIndex === null ? $i : $values[$keyIndex]] ??= array_combine($baseNames, array_slice($values, 0, $baseCount));

                foreach ($this->plan->flat as $node) {
                    $node->collect($values);
                }
            }
        } finally {
            self::$capturing = false;
            self::$statement = null;
        }

        if ($parents === []) {
            return [];
        }

        $models = $this->builder->getModel()->hydrate(array_values($parents))->all();

        foreach ($this->plan->nodes as $node) {
            $this->load($node, $models);
        }

        return $models;
    }

    /**
     * @param  array<int, string>  $baseNames
     */
    private function assignOffsets(int $offset, array $baseNames): void
    {
        foreach ($this->plan->flat as $node) {
            foreach ($node->parts() as $part) {
                $part->offset = $offset;
                $offset += count($part->aliases);
            }

            if ($node->isMorph()) {
                $node->typeOffset = $node->parent === null
                    ? $this->lastIndex($baseNames, $node->typeAttribute)
                    : $node->parent->offset + $node->parent->index($node->typeAttribute);
            }
        }
    }

    /**
     * @param  array<int, Model>  $parents
     */
    private function load(Node $node, array $parents): void
    {
        $relation = $node->relation;

        if ($node->isMorph()) {
            $this->loadMorph($node, $parents);

            return;
        }

        $models = $node->eloquent->getModel()->hydrate(array_values($node->items))->all();

        if ($relation instanceof BelongsToMany) {
            (fn () => $this->hydratePivotRelation($models))->call($relation);
        }

        foreach ($node->children as $child) {
            $this->load($child, $models);
        }

        if ($models !== [] && $node->remainingEagerLoads !== []) {
            $eagerLoads = $node->eloquent->getEagerLoads();
            $models = self::inEagerLoadOrder($node->eloquent->setEagerLoads($node->remainingEagerLoads)->eagerLoadRelations($models), $eagerLoads);
        }

        $relation->match(
            $relation->initRelation($parents, $node->name),
            $node->eloquent->applyAfterQueryCallbacks($relation->getRelated()->newCollection($models)),
            $node->name,
        );
    }

    /**
     * @param  array<int, Model>  $parents
     */
    private function loadMorph(Node $node, array $parents): void
    {
        $relation = $node->relation;
        $relation->addEagerConstraints($parents);
        $relation->initRelation($parents, $node->name);

        foreach ($node->segments as $type => $segment) {
            $models = $segment->eloquent->getModel()->hydrate(array_values($segment->items))->all();

            if ($models !== []) {
                $models = $segment->eloquent->eagerLoadRelations($models);
            }

            $results = $segment->eloquent->applyAfterQueryCallbacks($segment->eloquent->getModel()->newCollection($models));

            (fn () => $this->matchToMorphParents($type, $results))->call($relation);
        }

        // Types that were not joined are loaded the way Eloquent loads them.
        foreach (array_diff(array_keys($relation->getDictionary()), array_keys($node->segments)) as $type) {
            (fn () => $this->matchToMorphParents($type, $this->getResultsByType($type)))->call($relation);
        }
    }

    /**
     * Put the relations of the models in the order of the eager loads, as stock Eloquent sets them: the joined
     * ones were set before the ones loaded with separate queries.
     *
     * @param  array<int, Model>  $models
     * @param  array<string, mixed>  $eagerLoads
     * @return array<int, Model>
     */
    public static function inEagerLoadOrder(array $models, array $eagerLoads): array
    {
        $order = array_flip(array_filter(array_keys($eagerLoads), fn (string $name) => ! str_contains($name, '.')));

        foreach ($models as $model) {
            $model->setRelations(array_merge(array_intersect_key($order, $model->getRelations()), $model->getRelations()));
        }

        return $models;
    }

    /**
     * @param  array<int, string>  $names
     */
    private function lastIndex(array $names, string $name): ?int
    {
        $positions = array_keys($names, $name, true);

        return $positions === [] ? null : end($positions);
    }
}
