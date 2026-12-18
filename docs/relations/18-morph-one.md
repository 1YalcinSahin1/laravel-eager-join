# 18. One to One (Polymorphic)

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `18`)

```php
Teacher::with('photo')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `photo` | LEFT JOIN |

## Models

`Teacher::photo`

```php
public function photo(): MorphOne
{
    return $this->morphOne(Photo::class, 'imageable');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Teacher`](../../tests/Fixtures/School/Models/Teacher.php), [`Photo`](../../tests/Fixtures/School/Models/Photo.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "teachers";

select *
from "photos"
where "photos"."imageable_id" in (1, 2, 3, 4) and "photos"."imageable_type" = 'teacher';
```

With the package, 1 query:

```sql
select "teachers".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "teachers"
left join (select "photos"."id" as "__ej1_0", "photos"."imageable_type" as "__ej1_1", "photos"."imageable_id" as "__ej1_2", "photos"."path" as "__ej1_3", "photos"."created_at" as "__ej1_4", "photos"."updated_at" as "__ej1_5"
from "photos"
where "photos"."imageable_type" = 'teacher') as "ej1" on "ej1"."__ej1_2" = "teachers"."id"
order by "teachers"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/18-morph-one.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.01 → 1.19 (+17%) | 1.03 → 1.20 (+16%) | in PHP CPU | 38 → 49 (+30%) |
| SQLite | 100 | 2 → 1 | 4.32 → 4.25 (-2%) | 4.36 → 4.26 (-2%) | in PHP CPU | 248 → 262 (+5%) |
| SQLite | 1000 | 2 → 1 | 39.40 → 35.79 (-9%) | 39.35 → 35.81 (-9%) | in PHP CPU | 2,347 → 2,367 (+1%) |
| MySQL | 10 | 2 → 1 | 1.79 → 1.85 (+3%) | 1.33 → 1.44 (+8%) | 0.60 → 0.60 (+0%) | 71 → 79 (+12%) |
| MySQL | 100 | 2 → 1 | 6.22 → 5.92 (-5%) | 4.70 → 4.78 (+2%) | 1.70 → 1.10 (-35%) | 248 → 261 (+5%) |
| MySQL | 1000 | 2 → 1 | 43.62 → 43.86 (+1%) | 39.89 → 42.51 (+7%) | 4.00 → 6.20 (+55%) | 2,347 → 2,367 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 1.75 → 1.67 (-5%) | 1.27 → 1.33 (+5%) | 0.40 → 0.20 (-50%) | 38 → 49 (+30%) |
| PostgreSQL | 100 | 2 → 1 | 5.42 → 5.08 (-6%) | 4.56 → 4.43 (-3%) | 1.00 → 0.70 (-30%) | 248 → 262 (+5%) |
| PostgreSQL | 1000 | 2 → 1 | 44.39 → 36.85 (-17%) | 39.62 → 36.55 (-8%) | 5.20 → 2.00 (-62%) | 2,347 → 2,367 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
