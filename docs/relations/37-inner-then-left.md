# 37. Required, then optional relations in a chain

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `37`)

```php
Exam::with('student.classroom.school')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `student` | INNER JOIN |
| `student.classroom` | LEFT JOIN |
| `student.classroom.school` | LEFT JOIN |

## Models

`Exam::student`

```php
public function student(): BelongsTo
{
    return $this->belongsTo(Student::class);
}
```

`Student::classroom`

```php
public function classroom(): BelongsTo
{
    return $this->belongsTo(Classroom::class);
}
```

`Classroom::school`

```php
public function school(): BelongsTo
{
    return $this->belongsTo(School::class);
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Exam`](../../tests/Fixtures/School/Models/Exam.php), [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Classroom`](../../tests/Fixtures/School/Models/Classroom.php), [`School`](../../tests/Fixtures/School/Models/School.php)

## SQL

Stock Eloquent, 4 queries:

```sql
select *
from "exams";

select *
from "students"
where "students"."id" in (1, 2, 3, 5, 6, 7, 9, 10, 11, 13, 14, 15, 17, 18, 19, 21, 22, 23, 25, 26, 27, 29, 30);

select *
from "classrooms"
where "classrooms"."id" in (1, 2, 4, 5, 7);

select *
from "schools"
where "schools"."id" in (1, 2);
```

With the package, 1 query:

```sql
select "exams".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej2"."__ej2_0", "ej2"."__ej2_1", "ej2"."__ej2_2", "ej2"."__ej2_3", "ej2"."__ej2_4", "ej2"."__ej2_5", "ej3"."__ej3_0", "ej3"."__ej3_1", "ej3"."__ej3_2", "ej3"."__ej3_3"
from "exams"
inner join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5"
from "students") as "ej1" on "ej1"."__ej1_0" = "exams"."student_id"
left join (select "classrooms"."id" as "__ej2_0", "classrooms"."school_id" as "__ej2_1", "classrooms"."name" as "__ej2_2", "classrooms"."capacity" as "__ej2_3", "classrooms"."created_at" as "__ej2_4", "classrooms"."updated_at" as "__ej2_5"
from "classrooms") as "ej2" on "ej2"."__ej2_0" = "ej1"."__ej1_2"
left join (select "schools"."id" as "__ej3_0", "schools"."name" as "__ej3_1", "schools"."created_at" as "__ej3_2", "schools"."updated_at" as "__ej3_3"
from "schools") as "ej3" on "ej3"."__ej3_0" = "ej2"."__ej2_1"
order by "exams"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/37-inner-then-left.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 4 → 1 | 1.72 → 2.03 (+18%) | 1.72 → 2.03 (+18%) | in PHP CPU | 61 → 82 (+34%) |
| SQLite | 100 | 4 → 1 | 5.62 → 5.96 (+6%) | 5.64 → 5.98 (+6%) | in PHP CPU | 327 → 354 (+8%) |
| SQLite | 1000 | 4 → 1 | 46.88 → 45.52 (-3%) | 46.86 → 45.54 (-3%) | in PHP CPU | 2,993 → 3,067 (+2%) |
| MySQL | 10 | 4 → 1 | 2.88 → 2.57 (-11%) | 2.20 → 2.17 (-2%) | 0.80 → 0.30 (-63%) | 95 → 106 (+12%) |
| MySQL | 100 | 4 → 1 | 7.33 → 7.08 (-3%) | 6.30 → 6.35 (+1%) | 1.20 → 0.90 (-25%) | 358 → 354 (-1%) |
| MySQL | 1000 | 4 → 1 | 52.09 → 50.35 (-3%) | 48.06 → 47.14 (-2%) | 4.30 → 3.60 (-16%) | 2,992 → 3,067 (+3%) |
| PostgreSQL | 10 | 4 → 1 | 2.88 → 3.21 (+12%) | 2.12 → 2.42 (+14%) | 0.80 → 1.10 (+38%) | 61 → 82 (+34%) |
| PostgreSQL | 100 | 4 → 1 | 7.35 → 8.57 (+17%) | 6.28 → 7.61 (+21%) | 1.20 → 2.50 (+108%) | 327 → 354 (+8%) |
| PostgreSQL | 1000 | 4 → 1 | 51.13 → 52.33 (+2%) | 47.78 → 47.43 (-1%) | 4.00 → 5.40 (+35%) | 2,993 → 3,067 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
