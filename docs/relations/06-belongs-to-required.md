# 06. Belongs To (required foreign key)

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `06`)

```php
Exam::with('student')->get();
```

`exams.student_id` is NOT NULL and has a foreign key constraint, so every exam has a student: INNER JOIN.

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

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Exam`](../../tests/Fixtures/School/Models/Exam.php), [`Student`](../../tests/Fixtures/School/Models/Student.php)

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

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/06-belongs-to-required.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.01 → 1.18 (+17%) | 1.03 → 1.20 (+17%) | in PHP CPU | 42 → 51 (+22%) |
| SQLite | 100 | 2 → 1 | 4.15 → 4.36 (+5%) | 4.17 → 4.36 (+5%) | in PHP CPU | 272 → 285 (+5%) |
| SQLite | 1000 | 2 → 1 | 37.36 → 35.71 (-4%) | 37.33 → 35.73 (-4%) | in PHP CPU | 2,572 → 2,609 (+1%) |
| MySQL | 10 | 2 → 1 | 1.63 → 1.79 (+10%) | 1.28 → 1.46 (+14%) | 0.50 → 0.40 (-20%) | 73 → 77 (+6%) |
| MySQL | 100 | 2 → 1 | 5.10 → 5.30 (+4%) | 4.54 → 5.11 (+12%) | 0.60 → 0.70 (+17%) | 275 → 285 (+3%) |
| MySQL | 1000 | 2 → 1 | 42.08 → 39.09 (-7%) | 39.80 → 37.88 (-5%) | 3.40 → 2.50 (-26%) | 2,572 → 2,609 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 1.63 → 1.73 (+6%) | 1.25 → 1.35 (+8%) | 0.40 → 0.40 (+0%) | 42 → 51 (+22%) |
| PostgreSQL | 100 | 2 → 1 | 5.10 → 5.72 (+12%) | 4.49 → 4.55 (+1%) | 0.70 → 1.40 (+100%) | 272 → 285 (+5%) |
| PostgreSQL | 1000 | 2 → 1 | 39.89 → 38.66 (-3%) | 37.46 → 36.23 (-3%) | 2.90 → 3.00 (+3%) | 2,572 → 2,609 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
