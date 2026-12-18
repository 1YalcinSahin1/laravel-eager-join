# 08. Has One of Many: ofMany()

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `08`)

```php
Student::with('bestExam')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `bestExam` | LEFT JOIN |

## Models

`Student::bestExam`

```php
public function bestExam(): HasOne
{
    return $this->hasOne(Exam::class)->ofMany('score', 'max');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Exam`](../../tests/Fixtures/School/Models/Exam.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students";

select "exams".*
from "exams"
inner join (select max("exams"."id") as "id_aggregate", min("exams"."score") as "score_aggregate", "exams"."student_id"
from "exams"
inner join (select max("exams"."score") as "score_aggregate", "exams"."student_id"
from "exams"
where "exams"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) group by "exams"."student_id") as "bestExam" on "bestExam"."score_aggregate" = "exams"."score" and "bestExam"."student_id" = "exams"."student_id" group by "exams"."student_id") as "bestExam" on "bestExam"."id_aggregate" = "exams"."id" and "bestExam"."score_aggregate" = "exams"."score" and "bestExam"."student_id" = "exams"."student_id";
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "students"
left join (select "exams"."id" as "__ej1_0", "exams"."student_id" as "__ej1_1", "exams"."score" as "__ej1_2", "exams"."taken_at" as "__ej1_3", "exams"."created_at" as "__ej1_4", "exams"."updated_at" as "__ej1_5"
from "exams"
inner join (select max("exams"."id") as "id_aggregate", min("exams"."score") as "score_aggregate", "exams"."student_id"
from "exams"
inner join (select max("exams"."score") as "score_aggregate", "exams"."student_id"
from "exams" group by "exams"."student_id") as "bestExam" on "bestExam"."score_aggregate" = "exams"."score" and "bestExam"."student_id" = "exams"."student_id" group by "exams"."student_id") as "bestExam" on "bestExam"."id_aggregate" = "exams"."id" and "bestExam"."score_aggregate" = "exams"."score" and "bestExam"."student_id" = "exams"."student_id") as "ej1" on "ej1"."__ej1_1" = "students"."id"
order by "students"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/08-of-many.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.45 → 1.70 (+17%) | 1.46 → 1.72 (+17%) | in PHP CPU | 50 → 70 (+42%) |
| SQLite | 100 | 2 → 1 | 5.40 → 5.54 (+3%) | 5.40 → 5.56 (+3%) | in PHP CPU | 316 → 344 (+9%) |
| SQLite | 1000 | 2 → 1 | 46.96 → 44.14 (-6%) | 46.96 → 44.25 (-6%) | in PHP CPU | 2,973 → 3,021 (+2%) |
| MySQL | 10 | 2 → 1 | 2.43 → 2.53 (+4%) | 1.74 → 1.86 (+7%) | 0.80 → 0.80 (+0%) | 77 → 95 (+24%) |
| MySQL | 100 | 2 → 1 | 7.98 → 7.21 (-10%) | 6.27 → 5.65 (-10%) | 2.30 → 1.70 (-26%) | 315 → 344 (+9%) |
| MySQL | 1000 | 2 → 1 | 58.00 → 55.52 (-4%) | 48.08 → 44.03 (-8%) | 10.60 → 12.70 (+20%) | 2,973 → 3,021 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 2.31 → 2.55 (+11%) | 1.63 → 1.79 (+10%) | 0.70 → 0.90 (+29%) | 50 → 70 (+42%) |
| PostgreSQL | 100 | 2 → 1 | 8.08 → 8.62 (+7%) | 5.58 → 5.55 (-1%) | 2.60 → 3.20 (+23%) | 316 → 344 (+9%) |
| PostgreSQL | 1000 | 2 → 1 | 53.19 → 48.30 (-9%) | 45.46 → 41.92 (-8%) | 8.10 → 7.00 (-14%) | 2,973 → 3,021 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
