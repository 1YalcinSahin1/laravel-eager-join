# 36. Limit and unqualified columns on the parent

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `36`)

```php
Student::with('exams')->where('id', '>', 3)->latest('id')->limit(4)->get();
```

`id` exists in both tables. Related columns get unique aliases, so `where id` and `order by id` keep meaning the student.

## Joins

| Relation | Loaded with |
|---|---|
| `exams` | LEFT JOIN |

## Models

`Student::exams`

```php
public function exams(): HasMany
{
    return $this->hasMany(Exam::class);
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Exam`](../../tests/Fixtures/School/Models/Exam.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students"
where "id" > 3
order by "id" desc
limit 4;

select *
from "exams"
where "exams"."student_id" in (27, 28, 29, 30);
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from (select *
from "students"
where "id" > 3
order by "id" desc, "students"."id" asc
limit 4) as "students"
left join (select "exams"."id" as "__ej1_0", "exams"."student_id" as "__ej1_1", "exams"."score" as "__ej1_2", "exams"."taken_at" as "__ej1_3", "exams"."created_at" as "__ej1_4", "exams"."updated_at" as "__ej1_5"
from "exams") as "ej1" on "ej1"."__ej1_1" = "students"."id"
order by "students"."id" desc, "students"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/36-limit-and-ambiguous-columns.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 0.91 → 1.19 (+30%) | 0.92 → 1.20 (+30%) | in PHP CPU | 37 → 46 (+22%) |
| SQLite | 100 | 2 → 1 | 0.90 → 1.16 (+30%) | 0.91 → 1.18 (+30%) | in PHP CPU | 37 → 45 (+21%) |
| SQLite | 1000 | 2 → 1 | 0.93 → 1.18 (+28%) | 0.94 → 1.20 (+28%) | in PHP CPU | 37 → 46 (+21%) |
| MySQL | 10 | 2 → 1 | 1.58 → 1.76 (+11%) | 1.25 → 1.36 (+10%) | 0.50 → 0.50 (+0%) | 63 → 79 (+26%) |
| MySQL | 100 | 2 → 1 | 1.59 → 1.77 (+11%) | 1.20 → 1.39 (+16%) | 0.50 → 0.60 (+20%) | 63 → 78 (+25%) |
| MySQL | 1000 | 2 → 1 | 1.67 → 1.75 (+5%) | 1.24 → 1.35 (+9%) | 0.60 → 0.50 (-17%) | 63 → 79 (+25%) |
| PostgreSQL | 10 | 2 → 1 | 1.62 → 1.96 (+21%) | 1.22 → 1.44 (+17%) | 0.40 → 0.60 (+50%) | 37 → 46 (+23%) |
| PostgreSQL | 100 | 2 → 1 | 1.49 → 1.76 (+19%) | 1.13 → 1.35 (+19%) | 0.40 → 0.40 (+0%) | 37 → 46 (+23%) |
| PostgreSQL | 1000 | 2 → 1 | 1.57 → 1.73 (+10%) | 1.17 → 1.77 (+52%) | 0.40 → 0.60 (+50%) | 37 → 46 (+23%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
