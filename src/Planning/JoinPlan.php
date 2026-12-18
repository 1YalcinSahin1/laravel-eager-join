<?php

namespace Sineld\EagerJoin\Planning;

use Illuminate\Database\Query\Builder;

/**
 * @internal
 */
final class JoinPlan
{
    /**
     * @param  array<int, Node>  $nodes  top level nodes
     * @param  array<int, Node>  $flat  every node, depth first, in select order
     */
    public function __construct(
        public readonly Builder $query,
        public readonly array $nodes,
        public readonly array $flat,
        public readonly bool $wrapped,
        public readonly ?string $keyName,
    ) {}

    /**
     * @return array<int, string>
     */
    public function joinedNames(): array
    {
        return array_map(fn (Node $node) => $node->name, $this->nodes);
    }

    /**
     * @return array<string, string> relation path => join type
     */
    public function joinTypes(): array
    {
        $types = [];

        foreach ($this->flat as $node) {
            $types[$node->path] = $node->joinType;
        }

        return $types;
    }

    /**
     * The number of columns the joined relations add to each row.
     */
    public function width(): int
    {
        $width = 0;

        foreach ($this->flat as $node) {
            foreach ($node->parts() as $part) {
                $width += count($part->aliases);
            }
        }

        return $width;
    }
}
