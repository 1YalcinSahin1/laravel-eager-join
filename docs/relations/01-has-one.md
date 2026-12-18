# 01. Has One

[← All relations](../README.md) · Reference: [One to One](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `01`)

```php
Student::with('profile')->get();
```

A student may have no profile, so the profile is LEFT JOINed.

## Joins

| Relation | Loaded with |
|---|---|
| `profile` | LEFT JOIN |

## Models

`Student::profile`

```php
public function profile(): HasOne
{
    return $this->hasOne(Profile::class);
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

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/01-has-one.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.06 → 1.23 (+17%) | 1.12 → 1.25 (+11%) | in PHP CPU | 39 → 51 (+29%) |
| SQLite | 100 | 2 → 1 | 4.72 → 4.76 (+1%) | 5.01 → 4.75 (-5%) | in PHP CPU | 274 → 293 (+7%) |
| SQLite | 1000 | 2 → 1 | 43.59 → 39.61 (-9%) | 45.35 → 39.69 (-12%) | in PHP CPU | 2,602 → 2,643 (+2%) |
| MySQL | 10 | 2 → 1 | 1.80 → 1.88 (+5%) | 1.40 → 1.51 (+8%) | 0.60 → 0.50 (-17%) | 70 → 79 (+12%) |
| MySQL | 100 | 2 → 1 | 6.41 → 6.04 (-6%) | 5.50 → 5.06 (-8%) | 1.50 → 1.10 (-27%) | 273 → 292 (+7%) |
| MySQL | 1000 | 2 → 1 | 48.31 → 46.10 (-5%) | 44.30 → 42.45 (-4%) | 4.70 → 5.60 (+19%) | 2,601 → 2,643 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 1.75 → 1.79 (+2%) | 1.35 → 1.39 (+3%) | 0.30 → 0.30 (+0%) | 39 → 51 (+29%) |
| PostgreSQL | 100 | 2 → 1 | 5.71 → 5.92 (+4%) | 4.92 → 5.04 (+2%) | 0.80 → 1.10 (+38%) | 274 → 293 (+7%) |
| PostgreSQL | 1000 | 2 → 1 | 48.02 → 43.97 (-8%) | 44.81 → 40.70 (-9%) | 4.40 → 2.80 (-36%) | 2,602 → 2,643 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
