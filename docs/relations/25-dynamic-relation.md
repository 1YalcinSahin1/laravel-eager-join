# 25. Dynamic relationship (resolveRelationUsing)

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `25`)

```php
Student::with('homeroom')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `homeroom` | LEFT JOIN |

## Models

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Classroom`](../../tests/Fixtures/School/Models/Classroom.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students";

select *
from "classrooms"
where "classrooms"."id" in (1, 2, 4, 5, 7);
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "students"
left join (select "classrooms"."id" as "__ej1_0", "classrooms"."school_id" as "__ej1_1", "classrooms"."name" as "__ej1_2", "classrooms"."capacity" as "__ej1_3", "classrooms"."created_at" as "__ej1_4", "classrooms"."updated_at" as "__ej1_5"
from "classrooms") as "ej1" on "ej1"."__ej1_0" = "students"."classroom_id"
order by "students"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/25-dynamic-relation.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 0.90 → 1.11 (+23%) | 0.91 → 1.12 (+23%) | in PHP CPU | 37 → 42 (+14%) |
| SQLite | 100 | 2 → 1 | 3.50 → 3.72 (+6%) | 3.51 → 3.71 (+6%) | in PHP CPU | 191 → 203 (+6%) |
| SQLite | 1000 | 2 → 1 | 29.19 → 28.32 (-3%) | 29.42 → 28.34 (-4%) | in PHP CPU | 1,777 → 1,811 (+2%) |
| MySQL | 10 | 2 → 1 | 1.55 → 1.64 (+5%) | 1.18 → 1.35 (+14%) | 0.60 → 0.30 (-50%) | 66 → 75 (+13%) |
| MySQL | 100 | 2 → 1 | 4.43 → 4.48 (+1%) | 3.86 → 3.98 (+3%) | 0.80 → 0.60 (-25%) | 215 → 202 (-6%) |
| MySQL | 1000 | 2 → 1 | 31.52 → 30.73 (-2%) | 29.87 → 29.04 (-3%) | 2.00 → 2.00 (+0%) | 1,777 → 1,811 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 1.54 → 1.94 (+26%) | 1.18 → 1.38 (+17%) | 0.30 → 0.70 (+133%) | 37 → 42 (+14%) |
| PostgreSQL | 100 | 2 → 1 | 4.21 → 4.60 (+9%) | 3.68 → 3.81 (+4%) | 0.60 → 0.90 (+50%) | 191 → 203 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 32.29 → 30.58 (-5%) | 30.82 → 28.75 (-7%) | 2.10 → 2.20 (+5%) | 1,777 → 1,811 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
