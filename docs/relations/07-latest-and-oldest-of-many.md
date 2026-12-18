# 07. Has One of Many: latestOfMany() and oldestOfMany()

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `07`)

```php
Student::with('latestExam', 'firstExam')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `latestExam` | LEFT JOIN |
| `firstExam` | LEFT JOIN |

## Models

`Student::latestExam`

```php
public function latestExam(): HasOne
{
    return $this->hasOne(Exam::class)->latestOfMany('taken_at');
}
```

`Student::firstExam`

```php
public function firstExam(): HasOne
{
    return $this->hasOne(Exam::class)->oldestOfMany('taken_at');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Exam`](../../tests/Fixtures/School/Models/Exam.php)

## SQL

Stock Eloquent, 3 queries:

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

select "exams".*
from "exams"
inner join (select MAX("exams"."id") as "id_aggregate", min("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams"
inner join (select MIN("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams"
where "exams"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) group by "exams"."student_id") as "oldestOfMany" on "oldestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "oldestOfMany"."student_id" = "exams"."student_id" group by "exams"."student_id") as "oldestOfMany" on "oldestOfMany"."id_aggregate" = "exams"."id" and "oldestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "oldestOfMany"."student_id" = "exams"."student_id";
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej2"."__ej2_0", "ej2"."__ej2_1", "ej2"."__ej2_2", "ej2"."__ej2_3", "ej2"."__ej2_4", "ej2"."__ej2_5"
from "students"
left join (select "exams"."id" as "__ej1_0", "exams"."student_id" as "__ej1_1", "exams"."score" as "__ej1_2", "exams"."taken_at" as "__ej1_3", "exams"."created_at" as "__ej1_4", "exams"."updated_at" as "__ej1_5"
from "exams"
inner join (select MAX("exams"."id") as "id_aggregate", min("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams"
inner join (select MAX("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams" group by "exams"."student_id") as "latestOfMany" on "latestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "latestOfMany"."student_id" = "exams"."student_id" group by "exams"."student_id") as "latestOfMany" on "latestOfMany"."id_aggregate" = "exams"."id" and "latestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "latestOfMany"."student_id" = "exams"."student_id") as "ej1" on "ej1"."__ej1_1" = "students"."id"
left join (select "exams"."id" as "__ej2_0", "exams"."student_id" as "__ej2_1", "exams"."score" as "__ej2_2", "exams"."taken_at" as "__ej2_3", "exams"."created_at" as "__ej2_4", "exams"."updated_at" as "__ej2_5"
from "exams"
inner join (select MAX("exams"."id") as "id_aggregate", min("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams"
inner join (select MIN("exams"."taken_at") as "taken_at_aggregate", "exams"."student_id"
from "exams" group by "exams"."student_id") as "oldestOfMany" on "oldestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "oldestOfMany"."student_id" = "exams"."student_id" group by "exams"."student_id") as "oldestOfMany" on "oldestOfMany"."id_aggregate" = "exams"."id" and "oldestOfMany"."taken_at_aggregate" = "exams"."taken_at" and "oldestOfMany"."student_id" = "exams"."student_id") as "ej2" on "ej2"."__ej2_1" = "students"."id"
order by "students"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/07-latest-and-oldest-of-many.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 3 → 1 | 2.43 → 2.72 (+12%) | 2.44 → 2.73 (+12%) | in PHP CPU | 64 → 111 (+73%) |
| SQLite | 100 | 3 → 1 | 8.77 → 8.60 (-2%) | 8.79 → 8.62 (-2%) | in PHP CPU | 432 → 496 (+15%) |
| SQLite | 1000 | 3 → 1 | 77.25 → 70.09 (-9%) | 77.26 → 70.10 (-9%) | in PHP CPU | 4,118 → 4,257 (+3%) |
| MySQL | 10 | 3 → 1 | 4.10 → 3.87 (-6%) | 3.45 → 2.81 (-18%) | 1.80 → 1.10 (-39%) | 91 → 129 (+42%) |
| MySQL | 100 | 3 → 1 | 12.85 → 12.22 (-5%) | 9.62 → 9.50 (-1%) | 3.80 → 3.00 (-21%) | 432 → 496 (+15%) |
| MySQL | 1000 | 3 → 1 | 96.72 → 89.42 (-8%) | 76.97 → 69.80 (-9%) | 20.70 → 19.90 (-4%) | 4,117 → 4,256 (+3%) |
| PostgreSQL | 10 | 3 → 1 | 3.83 → 4.04 (+5%) | 2.66 → 2.74 (+3%) | 1.20 → 1.40 (+17%) | 64 → 111 (+73%) |
| PostgreSQL | 100 | 3 → 1 | 13.70 → 13.98 (+2%) | 8.94 → 8.36 (-6%) | 4.90 → 5.60 (+14%) | 432 → 496 (+15%) |
| PostgreSQL | 1000 | 3 → 1 | 88.41 → 75.96 (-14%) | 73.98 → 64.39 (-13%) | 15.10 → 12.30 (-19%) | 4,118 → 4,257 (+3%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
