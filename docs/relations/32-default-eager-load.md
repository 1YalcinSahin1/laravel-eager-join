# 32. Eager loading by default ($with)

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `32`)

```php
ExamWithStudent::query()->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `student` | INNER JOIN |

## Models

`Exam::student`

```php
public function student(): BelongsTo
{
    return $this->belongsTo(Student::class);
}
```

`ExamWithStudent::$with`

```php
protected $with = ['student'];
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`ExamWithStudent`](../../tests/Fixtures/School/Models/ExamWithStudent.php), [`Student`](../../tests/Fixtures/School/Models/Student.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "exams";

select *
from "students"
where "students"."id" in (1, 2, 3, 5, 6, 7, 9, 10, 11, 13, 14, 15, 17, 18, 19, 21, 22, 23, 25, 26, 27, 29, 30);
```

With the package, 1 query:

```sql
select "exams".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "exams"
inner join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5"
from "students") as "ej1" on "ej1"."__ej1_0" = "exams"."student_id"
order by "exams"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/32-default-eager-load.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 0.96 → 1.16 (+20%) | 0.98 → 1.18 (+20%) | in PHP CPU | 43 → 52 (+21%) |
| SQLite | 100 | 2 → 1 | 4.16 → 4.22 (+1%) | 4.18 → 4.25 (+2%) | in PHP CPU | 285 → 298 (+5%) |
| SQLite | 1000 | 2 → 1 | 37.44 → 36.22 (-3%) | 37.45 → 36.23 (-3%) | in PHP CPU | 2,697 → 2,734 (+1%) |
| MySQL | 10 | 2 → 1 | 1.73 → 1.71 (-1%) | 1.61 → 1.46 (-9%) | 0.80 → 0.40 (-50%) | 75 → 78 (+4%) |
| MySQL | 100 | 2 → 1 | 5.46 → 5.31 (-3%) | 4.87 → 4.93 (+1%) | 0.80 → 0.80 (+0%) | 288 → 298 (+3%) |
| MySQL | 1000 | 2 → 1 | 42.34 → 40.38 (-5%) | 39.57 → 37.89 (-4%) | 3.10 → 2.50 (-19%) | 2,697 → 2,734 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 1.64 → 1.72 (+5%) | 1.24 → 1.37 (+10%) | 0.40 → 0.50 (+25%) | 43 → 52 (+21%) |
| PostgreSQL | 100 | 2 → 1 | 5.05 → 5.62 (+11%) | 4.45 → 4.47 (+0%) | 0.60 → 1.20 (+100%) | 285 → 298 (+5%) |
| PostgreSQL | 1000 | 2 → 1 | 40.18 → 38.95 (-3%) | 37.78 → 36.54 (-3%) | 2.80 → 3.00 (+7%) | 2,697 → 2,734 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
