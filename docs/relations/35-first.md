# 35. first() with a to-one relation

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `35`)

```php
Exam::with('student')->first();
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

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Exam`](../../tests/Fixtures/School/Models/Exam.php), [`Student`](../../tests/Fixtures/School/Models/Student.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "exams"
limit 1;

select *
from "students"
where "students"."id" in (1);
```

With the package, 1 query:

```sql
select "exams".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "exams"
inner join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5"
from "students") as "ej1" on "ej1"."__ej1_0" = "exams"."student_id"
order by "exams"."id" asc
limit 1;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/35-first.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 0.64 → 0.86 (+36%) | 0.64 → 0.88 (+36%) | in PHP CPU | 37 → 37 (+0%) |
| SQLite | 100 | 2 → 1 | 0.62 → 0.87 (+40%) | 0.63 → 0.89 (+40%) | in PHP CPU | 37 → 37 (+0%) |
| SQLite | 1000 | 2 → 1 | 0.63 → 0.87 (+40%) | 0.64 → 0.89 (+39%) | in PHP CPU | 37 → 37 (+0%) |
| MySQL | 10 | 2 → 1 | 1.34 → 1.31 (-2%) | 0.96 → 1.06 (+10%) | 0.40 → 0.20 (-50%) | 53 → 70 (+32%) |
| MySQL | 100 | 2 → 1 | 1.39 → 1.33 (-5%) | 1.60 → 1.05 (-34%) | 0.50 → 0.30 (-40%) | 53 → 70 (+32%) |
| MySQL | 1000 | 2 → 1 | 1.30 → 1.34 (+3%) | 0.96 → 1.07 (+12%) | 0.60 → 0.20 (-67%) | 53 → 70 (+32%) |
| PostgreSQL | 10 | 2 → 1 | 1.22 → 1.58 (+29%) | 0.90 → 1.28 (+43%) | 0.40 → 0.50 (+25%) | 37 → 37 (+0%) |
| PostgreSQL | 100 | 2 → 1 | 1.25 → 1.48 (+19%) | 0.91 → 1.11 (+21%) | 0.40 → 0.50 (+25%) | 37 → 37 (+0%) |
| PostgreSQL | 1000 | 2 → 1 | 1.18 → 1.51 (+28%) | 0.89 → 1.25 (+40%) | 0.40 → 0.50 (+25%) | 37 → 37 (+0%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
