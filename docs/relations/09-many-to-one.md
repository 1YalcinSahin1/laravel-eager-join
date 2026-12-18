# 09. Converting a Has Many to Has One with one()

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `09`)

```php
Student::with('latestExamViaOne')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `latestExamViaOne` | LEFT JOIN |

## Models

`Student::latestExamViaOne`

```php
public function latestExamViaOne(): HasOne
{
    return $this->exams()->one()->latestOfMany('taken_at');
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
inner join (select MAX("exams"."id") as "id_aggregate", min("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams"
inner join (select MAX("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams"
where "exams"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) group by "exams"."student_id") as "latestOfMany" on "latestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "latestOfMany"."student_id" = "exams"."student_id" group by "exams"."student_id") as "latestOfMany" on "latestOfMany"."id_aggregate" = "exams"."id" and "latestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "latestOfMany"."student_id" = "exams"."student_id";
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "students"
left join (select "exams"."id" as "__ej1_0", "exams"."student_id" as "__ej1_1", "exams"."score" as "__ej1_2", "exams"."taken_at" as "__ej1_3", "exams"."created_at" as "__ej1_4", "exams"."updated_at" as "__ej1_5"
from "exams"
inner join (select MAX("exams"."id") as "id_aggregate", min("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams"
inner join (select MAX("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams" group by "exams"."student_id") as "latestOfMany" on "latestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "latestOfMany"."student_id" = "exams"."student_id" group by "exams"."student_id") as "latestOfMany" on "latestOfMany"."id_aggregate" = "exams"."id" and "latestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "latestOfMany"."student_id" = "exams"."student_id") as "ej1" on "ej1"."__ej1_1" = "students"."id"
order by "students"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/09-many-to-one.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.49 → 1.74 (+17%) | 1.49 → 1.75 (+17%) | in PHP CPU | 50 → 71 (+42%) |
| SQLite | 100 | 2 → 1 | 5.42 → 5.57 (+3%) | 5.44 → 5.59 (+3%) | in PHP CPU | 316 → 344 (+9%) |
| SQLite | 1000 | 2 → 1 | 47.49 → 45.16 (-5%) | 47.60 → 45.24 (-5%) | in PHP CPU | 2,973 → 3,021 (+2%) |
| MySQL | 10 | 2 → 1 | 2.62 → 2.50 (-5%) | 1.88 → 1.81 (-4%) | 1.00 → 0.80 (-20%) | 77 → 95 (+24%) |
| MySQL | 100 | 2 → 1 | 7.58 → 7.01 (-8%) | 5.72 → 5.53 (-3%) | 2.00 → 1.60 (-20%) | 316 → 344 (+9%) |
| MySQL | 1000 | 2 → 1 | 58.36 → 56.23 (-4%) | 47.95 → 44.79 (-7%) | 11.20 → 13.20 (+18%) | 2,973 → 3,021 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 2.41 → 2.64 (+9%) | 1.68 → 1.85 (+10%) | 0.80 → 0.90 (+12%) | 50 → 71 (+42%) |
| PostgreSQL | 100 | 2 → 1 | 8.44 → 8.76 (+4%) | 6.10 → 5.62 (-8%) | 2.90 → 3.20 (+10%) | 316 → 344 (+9%) |
| PostgreSQL | 1000 | 2 → 1 | 54.24 → 50.35 (-7%) | 47.24 → 44.97 (-5%) | 8.20 → 7.50 (-9%) | 2,973 → 3,021 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
