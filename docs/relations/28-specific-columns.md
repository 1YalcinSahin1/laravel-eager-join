# 28. Eager loading specific columns

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `28`)

```php
Classroom::with('students:id,name,classroom_id')->get();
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

select "id", "name", "classroom_id"
from "students"
where "students"."classroom_id" in (1, 2, 3, 4, 5, 6, 7);
```

With the package, 1 query:

```sql
select "classrooms".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2"
from "classrooms"
left join (select "id" as "__ej1_0", "name" as "__ej1_1", "classroom_id" as "__ej1_2"
from "students") as "ej1" on "ej1"."__ej1_2" = "classrooms"."id"
order by "classrooms"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/28-specific-columns.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.75 → 1.98 (+13%) | 1.75 → 1.99 (+14%) | in PHP CPU | 78 → 91 (+17%) |
| SQLite | 100 | 2 → 1 | 11.90 → 12.48 (+5%) | 11.81 → 12.49 (+6%) | in PHP CPU | 640 → 680 (+6%) |
| SQLite | 1000 | 2 → 1 | 112.48 → 119.06 (+6%) | 113.18 → 125.46 (+11%) | in PHP CPU | 6,147 → 6,436 (+5%) |
| MySQL | 10 | 2 → 1 | 2.46 → 2.55 (+3%) | 2.03 → 2.16 (+6%) | 0.60 → 0.50 (-17%) | 88 → 96 (+9%) |
| MySQL | 100 | 2 → 1 | 13.45 → 14.38 (+7%) | 11.89 → 12.73 (+7%) | 1.70 → 1.80 (+6%) | 639 → 680 (+6%) |
| MySQL | 1000 | 2 → 1 | 118.94 → 134.03 (+13%) | 114.24 → 122.36 (+7%) | 5.50 → 15.20 (+176%) | 6,147 → 6,436 (+5%) |
| PostgreSQL | 10 | 2 → 1 | 2.50 → 2.56 (+3%) | 2.01 → 2.16 (+8%) | 0.50 → 0.50 (+0%) | 78 → 92 (+18%) |
| PostgreSQL | 100 | 2 → 1 | 12.90 → 14.43 (+12%) | 11.96 → 12.62 (+5%) | 1.10 → 1.90 (+73%) | 640 → 680 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 122.86 → 124.79 (+2%) | 115.53 → 118.97 (+3%) | 6.50 → 6.20 (-5%) | 6,147 → 6,436 (+5%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
