# 04. Has Many

[← All relations](../README.md) · Reference: [One to Many](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `04`)

```php
Classroom::with('students')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `students` | LEFT JOIN |

## Models

`Classroom::students`

```php
public function students(): HasMany
{
    return $this->hasMany(Student::class);
}
```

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

With the package, 1 query:

```sql
select "classrooms".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "classrooms"
left join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5"
from "students") as "ej1" on "ej1"."__ej1_2" = "classrooms"."id"
order by "classrooms"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/04-has-many.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.77 → 2.05 (+16%) | 1.82 → 2.06 (+13%) | in PHP CPU | 81 → 95 (+17%) |
| SQLite | 100 | 2 → 1 | 12.06 → 12.80 (+6%) | 12.05 → 12.82 (+6%) | in PHP CPU | 682 → 723 (+6%) |
| SQLite | 1000 | 2 → 1 | 115.96 → 121.52 (+5%) | 115.97 → 121.47 (+5%) | in PHP CPU | 6,583 → 6,873 (+4%) |
| MySQL | 10 | 2 → 1 | 2.44 → 2.66 (+9%) | 2.04 → 2.24 (+10%) | 0.50 → 0.50 (+0%) | 91 → 100 (+10%) |
| MySQL | 100 | 2 → 1 | 14.96 → 15.40 (+3%) | 13.96 → 13.53 (-3%) | 2.30 → 2.40 (+4%) | 682 → 723 (+6%) |
| MySQL | 1000 | 2 → 1 | 126.08 → 145.25 (+15%) | 121.62 → 128.89 (+6%) | 7.20 → 20.00 (+178%) | 6,583 → 6,872 (+4%) |
| PostgreSQL | 10 | 2 → 1 | 2.40 → 2.58 (+7%) | 1.99 → 2.15 (+8%) | 0.50 → 0.50 (+0%) | 81 → 95 (+18%) |
| PostgreSQL | 100 | 2 → 1 | 12.88 → 14.35 (+11%) | 11.81 → 12.63 (+7%) | 1.30 → 2.10 (+62%) | 682 → 723 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 120.43 → 125.52 (+4%) | 114.20 → 119.96 (+5%) | 7.40 → 7.90 (+7%) | 6,583 → 6,873 (+4%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
