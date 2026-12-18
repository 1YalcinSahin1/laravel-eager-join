# 33. Lazy eager loading (load) is left to Eloquent

[← All relations](../README.md) · Reference: [Bonus: lazy eager loading](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `33`)

```php
Classroom::get()->load('students');
```

`load()` runs after the parent query, so there is nothing to join: it stays a separate query.

## Joins

Nothing is joined: this usage does not go through the eager loading of a query.

## Models

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Classroom`](../../tests/Fixtures/School/Models/Classroom.php), [`Student`](../../tests/Fixtures/School/Models/Student.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "classrooms";

select *
from "students"
where "students"."classroom_id" in (1, 2, 3, 4, 5, 6, 7);
```

With the package, 2 queries:

```sql
select *
from "classrooms";

select *
from "students"
where "students"."classroom_id" in (1, 2, 3, 4, 5, 6, 7);
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/33-lazy-eager-load.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 2 | 1.72 → 1.70 (-1%) | 1.73 → 1.71 (-1%) | in PHP CPU | 78 → 78 (+0%) |
| SQLite | 100 | 2 → 2 | 11.65 → 11.68 (+0%) | 11.69 → 11.69 (+0%) | in PHP CPU | 679 → 679 (+0%) |
| SQLite | 1000 | 2 → 2 | 114.27 → 114.17 (+0%) | 114.33 → 114.19 (+0%) | in PHP CPU | 6,580 → 6,580 (+0%) |
| MySQL | 10 | 2 → 2 | 2.53 → 2.61 (+3%) | 2.09 → 2.08 (+0%) | 0.60 → 0.50 (-17%) | 88 → 88 (+0%) |
| MySQL | 100 | 2 → 2 | 13.80 → 14.08 (+2%) | 12.04 → 12.27 (+2%) | 2.00 → 2.00 (+0%) | 679 → 679 (+0%) |
| MySQL | 1000 | 2 → 2 | 125.31 → 123.83 (-1%) | 121.24 → 116.77 (-4%) | 7.20 → 7.10 (-1%) | 6,580 → 6,580 (+0%) |
| PostgreSQL | 10 | 2 → 2 | 2.42 → 2.37 (-2%) | 1.96 → 1.96 (+0%) | 0.40 → 0.40 (+0%) | 78 → 78 (+0%) |
| PostgreSQL | 100 | 2 → 2 | 12.98 → 13.00 (+0%) | 11.93 → 11.95 (+0%) | 1.10 → 1.10 (+0%) | 679 → 679 (+0%) |
| PostgreSQL | 1000 | 2 → 2 | 120.37 → 119.38 (-1%) | 114.17 → 113.13 (-1%) | 7.40 → 7.40 (+0%) | 6,580 → 6,580 (+0%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
