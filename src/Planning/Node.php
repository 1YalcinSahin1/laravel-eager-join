<?php

namespace Sineld\EagerJoin\Planning;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;

/**
 * One joined eager load. A morphTo node joins one segment per morph type.
 *
 * @internal
 */
final class Node
{
    public string $alias;

    public EloquentBuilder $eloquent;

    public Builder $query;

    public string $joinType = 'left';

    public bool $multiplies = false;

    public bool $toMany = false;

    /** @var array<int, string> attribute names of the selected columns, in select order */
    public array $names = [];

    /** @var array<int, string> select aliases of the columns, in select order */
    public array $aliases = [];

    /** @var array<int, string> select expressions of the columns, in select order */
    public array $expressions = [];

    public int $keyIndex;

    public ?int $keyNameIndex = null;

    public string $parentAttribute;

    /** @var array<int, array{0: string, 1: string}> alias and direction */
    public array $orders = [];

    /** @var array<int, Node> */
    public array $children = [];

    /** @var array<string, \Closure> */
    public array $remainingEagerLoads = [];

    public ?string $typeAttribute = null;

    public ?string $typeValue = null;

    /** @var array<string, Node> morph type => segment */
    public array $segments = [];

    /** @var array<int, int> pivot columns, which tell pivot rows of the same models apart */
    public array $pivotIndexes = [];

    /** Whether its query only reads the rows of its parents (so its children can be narrowed to them too). */
    public bool $narrowed = false;

    public int $offset = 0;

    public ?int $typeOffset = null;

    /** @var array<string, array<string, mixed>> */
    public array $items = [];

    public function __construct(
        public readonly string $name,
        public readonly string $path,
        public readonly Relation $relation,
        public readonly ?Node $parent,
    ) {}

    /**
     * The position of an attribute among the selected columns (the last one wins, like PDO).
     */
    public function index(string $attribute): ?int
    {
        $positions = array_keys($this->names, $attribute, true);

        return $positions === [] ? null : end($positions);
    }

    public function aliasOf(string $attribute): string
    {
        return $this->aliases[$this->index($attribute)];
    }

    public function hasAncestor(Node $node): bool
    {
        for ($parent = $this->parent; $parent !== null; $parent = $parent->parent) {
            if ($parent === $node) {
                return true;
            }
        }

        return false;
    }

    public function isMorph(): bool
    {
        return $this->typeAttribute !== null;
    }

    /**
     * @return array<int, Node> the parts that are joined: the segments of a morphTo node, else itself
     */
    public function parts(): array
    {
        return $this->isMorph() ? array_values($this->segments) : [$this];
    }

    /**
     * Keep the related row of one result row, once per identity.
     *
     * @param  array<int, mixed>  $values
     */
    public function collect(array $values): void
    {
        if ($this->isMorph()) {
            ($this->segments[(string) $values[$this->typeOffset]] ?? null)?->collect($values);

            return;
        }

        $offset = $this->offset;
        $key = $values[$offset + $this->keyIndex];

        if ($key === null) {
            return;
        }

        // Without the model's key the relation does not multiply (planned so): one row per key at most.
        $identity = $this->keyNameIndex === null ? (string) $key : $key."\0".$values[$offset + $this->keyNameIndex];

        foreach ($this->pivotIndexes as $index) {
            $identity .= "\0".$values[$offset + $index];
        }

        // Most rows repeat a related row already kept: check before slicing.
        if (! isset($this->items[$identity])) {
            $this->items[$identity] = array_combine($this->names, array_slice($values, $offset, count($this->names)));
        }
    }
}
