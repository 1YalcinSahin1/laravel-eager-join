# 34. paginate() with a to-many relation

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `34`)

```php
Classroom::with('students')->paginate(3);
```

The page is cut in a derived table before the join, so the LIMIT counts classrooms, not joined rows. The total still comes from its own count query.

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

Stock Eloquent, 3 queries:

```sql
select count(*) as "aggregate"
from "classrooms";

select *
from "classrooms"
limit 3 offset 0;

select *
from "students"
where "students"."classroom_id" in (1, 2, 3);
```

With the package, 2 queries:

```sql
select count(*) as "aggregate"
from "classrooms";

select "classrooms".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from (select *
from "classrooms"
order by "classrooms"."id" asc
limit 3 offset 0) as "classrooms"
left join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5"
from "students") as "ej1" on "ej1"."__ej1_2" = "classrooms"."id"
order by "classrooms"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/34-paginate.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 3 → 2 | 1.17 → 1.49 (+28%) | 1.19 → 1.50 (+27%) | in PHP CPU | 37 → 46 (+25%) |
| SQLite | 100 | 3 → 2 | 1.19 → 1.50 (+26%) | 1.20 → 1.50 (+25%) | in PHP CPU | 37 → 46 (+25%) |
| SQLite | 1000 | 3 → 2 | 1.22 → 1.55 (+27%) | 1.23 → 1.55 (+27%) | in PHP CPU | 37 → 46 (+25%) |
| MySQL | 10 | 3 → 2 | 2.15 → 2.48 (+15%) | 1.59 → 1.80 (+13%) | 0.60 → 0.70 (+17%) | 62 → 78 (+27%) |
| MySQL | 100 | 3 → 2 | 2.23 → 2.43 (+9%) | 1.56 → 1.76 (+13%) | 0.80 → 0.80 (+0%) | 62 → 78 (+27%) |
| MySQL | 1000 | 3 → 2 | 2.55 → 2.98 (+17%) | 1.72 → 2.08 (+20%) | 1.00 → 1.10 (+10%) | 62 → 78 (+27%) |
| PostgreSQL | 10 | 3 → 2 | 2.30 → 2.62 (+14%) | 1.68 → 2.15 (+28%) | 0.80 → 0.70 (-13%) | 37 → 49 (+33%) |
| PostgreSQL | 100 | 3 → 2 | 2.07 → 2.33 (+13%) | 1.60 → 1.74 (+9%) | 0.60 → 0.60 (+0%) | 37 → 49 (+33%) |
| PostgreSQL | 1000 | 3 → 2 | 2.09 → 2.44 (+17%) | 1.52 → 1.75 (+15%) | 0.70 → 0.80 (+14%) | 37 → 49 (+33%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
