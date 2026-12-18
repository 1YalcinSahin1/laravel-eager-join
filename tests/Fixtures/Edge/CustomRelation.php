<?php

namespace Sineld\EagerJoin\Tests\Fixtures\Edge;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * A relation type the package does not know.
 */
class CustomRelation extends Relation
{
    public function addConstraints()
    {
        if (static::$constraints) {
            $this->query->where('student_id', $this->parent->getKey());
        }
    }

    public function addEagerConstraints(array $models)
    {
        $this->query->whereIn('student_id', $this->getKeys($models));
    }

    public function initRelation(array $models, $relation)
    {
        foreach ($models as $model) {
            $model->setRelation($relation, $this->related->newCollection());
        }

        return $models;
    }

    public function match(array $models, Collection $results, $relation)
    {
        $grouped = $results->groupBy('student_id');

        foreach ($models as $model) {
            $model->setRelation($relation, $this->related->newCollection($grouped->get($model->getKey(), collect())->all()));
        }

        return $models;
    }

    public function getResults()
    {
        return $this->query->get();
    }
}
