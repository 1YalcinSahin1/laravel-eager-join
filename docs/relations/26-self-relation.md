# 26. Self relation, nested twice

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `26`)

```php
Course::with('prerequisite.prerequisite')->get();
```

The same table is joined twice under different aliases.

## Joins

| Relation | Loaded with |
|---|---|
| `prerequisite` | LEFT JOIN |
| `prerequisite.prerequisite` | LEFT JOIN |

## Models

`Course::prerequisite`

```php
public function prerequisite(): BelongsTo
{
    return $this->belongsTo(Course::class, 'prerequisite_id');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Course`](../../tests/Fixtures/School/Models/Course.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "courses"
where "courses"."deleted_at" is null;

select *
from "courses"
where "courses"."id" in (1, 3) and "courses"."deleted_at" is null;
```

With the package, 1 query:

```sql
select "courses".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej2"."__ej2_0", "ej2"."__ej2_1", "ej2"."__ej2_2", "ej2"."__ej2_3", "ej2"."__ej2_4", "ej2"."__ej2_5", "ej2"."__ej2_6"
from "courses"
left join (select "courses"."id" as "__ej1_0", "courses"."title" as "__ej1_1", "courses"."description" as "__ej1_2", "courses"."prerequisite_id" as "__ej1_3", "courses"."created_at" as "__ej1_4", "courses"."updated_at" as "__ej1_5", "courses"."deleted_at" as "__ej1_6"
from "courses"
where "courses"."deleted_at" is null) as "ej1" on "ej1"."__ej1_0" = "courses"."prerequisite_id"
left join (select "courses"."id" as "__ej2_0", "courses"."title" as "__ej2_1", "courses"."description" as "__ej2_2", "courses"."prerequisite_id" as "__ej2_3", "courses"."created_at" as "__ej2_4", "courses"."updated_at" as "__ej2_5", "courses"."deleted_at" as "__ej2_6"
from "courses"
where "courses"."deleted_at" is null) as "ej2" on "ej2"."__ej2_0" = "ej1"."__ej1_3"
where "courses"."deleted_at" is null
order by "courses"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/26-self-relation.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.27 → 1.72 (+35%) | 1.74 → 1.74 (+0%) | in PHP CPU | 59 → 81 (+37%) |
| SQLite | 100 | 2 → 1 | 4.02 → 4.53 (+13%) | 4.00 → 4.53 (+13%) | in PHP CPU | 266 → 293 (+10%) |
| SQLite | 1000 | 2 → 1 | 31.81 → 31.24 (-2%) | 31.84 → 31.26 (-2%) | in PHP CPU | 2,359 → 2,417 (+2%) |
| MySQL | 10 | 2 → 1 | 1.86 → 2.31 (+25%) | 1.46 → 1.95 (+33%) | 0.50 → 0.40 (-20%) | 84 → 107 (+26%) |
| MySQL | 100 | 2 → 1 | 4.71 → 5.21 (+11%) | 4.11 → 4.63 (+12%) | 0.70 → 0.70 (+0%) | 265 → 293 (+10%) |
| MySQL | 1000 | 2 → 1 | 34.62 → 33.77 (-2%) | 32.08 → 31.66 (-1%) | 2.90 → 2.40 (-17%) | 2,359 → 2,416 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 1.84 → 2.86 (+55%) | 1.42 → 2.33 (+64%) | 0.50 → 0.80 (+60%) | 59 → 81 (+37%) |
| PostgreSQL | 100 | 2 → 1 | 4.85 → 5.40 (+11%) | 4.28 → 4.72 (+10%) | 0.70 → 1.00 (+43%) | 266 → 293 (+10%) |
| PostgreSQL | 1000 | 2 → 1 | 34.92 → 35.51 (+2%) | 34.11 → 33.18 (-3%) | 2.40 → 2.50 (+4%) | 2,359 → 2,417 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
