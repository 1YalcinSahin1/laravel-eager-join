# 03. Has One with a default model

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `03`)

```php
Student::with('profileOrDefault')->get();
```

Students without a profile get the `withDefault()` model, exactly as with stock Eloquent.

## Joins

| Relation | Loaded with |
|---|---|
| `profileOrDefault` | LEFT JOIN |

## Models

`Student::profileOrDefault`

```php
public function profileOrDefault(): HasOne
{
    return $this->hasOne(Profile::class)->withDefault(['bio' => 'No profile yet']);
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Profile`](../../tests/Fixtures/School/Models/Profile.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students";

select *
from "profiles"
where "profiles"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30);
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "students"
left join (select "profiles"."id" as "__ej1_0", "profiles"."bio" as "__ej1_1", "profiles"."avatar" as "__ej1_2", "profiles"."student_id" as "__ej1_3", "profiles"."created_at" as "__ej1_4", "profiles"."updated_at" as "__ej1_5"
from "profiles") as "ej1" on "ej1"."__ej1_3" = "students"."id"
order by "students"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/03-has-one-with-default.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.40 → 1.56 (+12%) | 1.41 → 1.57 (+11%) | in PHP CPU | 50 → 62 (+23%) |
| SQLite | 100 | 2 → 1 | 8.37 → 8.29 (-1%) | 8.36 → 8.29 (-1%) | in PHP CPU | 383 → 402 (+5%) |
| SQLite | 1000 | 2 → 1 | 79.40 → 75.58 (-5%) | 79.36 → 75.62 (-5%) | in PHP CPU | 3,696 → 3,737 (+1%) |
| MySQL | 10 | 2 → 1 | 2.19 → 2.31 (+6%) | 1.96 → 1.94 (-1%) | 0.70 → 0.60 (-14%) | 81 → 79 (-3%) |
| MySQL | 100 | 2 → 1 | 9.67 → 9.35 (-3%) | 8.65 → 9.25 (+7%) | 1.40 → 1.10 (-21%) | 383 → 402 (+5%) |
| MySQL | 1000 | 2 → 1 | 85.41 → 81.99 (-4%) | 83.53 → 76.68 (-8%) | 5.10 → 5.60 (+10%) | 3,695 → 3,737 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 2.23 → 2.24 (+0%) | 1.86 → 1.86 (+0%) | 0.50 → 0.50 (+0%) | 50 → 62 (+23%) |
| PostgreSQL | 100 | 2 → 1 | 9.08 → 9.32 (+3%) | 8.35 → 8.24 (-1%) | 0.80 → 1.10 (+38%) | 383 → 402 (+5%) |
| PostgreSQL | 1000 | 2 → 1 | 82.07 → 76.89 (-6%) | 78.19 → 74.80 (-4%) | 4.50 → 2.60 (-42%) | 3,696 → 3,737 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
