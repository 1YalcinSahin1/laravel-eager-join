# 05. Has Many with chaperone()

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `05`)

```php
Classroom::with('studentsWithClassroom')->get();
```

Each student gets its classroom set without another query, through Eloquent's own `match()`.

## Joins

| Relation | Loaded with |
|---|---|
| `studentsWithClassroom` | LEFT JOIN |

## Models

`Classroom::studentsWithClassroom`

```php
public function studentsWithClassroom(): HasMany
{
    return $this->hasMany(Student::class)->chaperone('classroom');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Classroom`](../../tests/Fixtures/School/Models/Classroom.php), [`Student`](../../tests/Fixtures/School/Models/Student.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "classrooms";

select *
from "students"
where "students"."classroom_id" in (1, 2, 3, 4, 5, 6, 7);
```

With the package, 1 query:

```sql
select "classrooms".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "classrooms"
left join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5"
from "students") as "ej1" on "ej1"."__ej1_2" = "classrooms"."id"
order by "classrooms"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/05-has-many-chaperone.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.79 → 2.07 (+16%) | 1.79 → 2.07 (+16%) | in PHP CPU | 95 → 110 (+17%) |
| SQLite | 100 | 2 → 1 | 12.38 → 13.23 (+7%) | 12.37 → 13.23 (+7%) | in PHP CPU | 829 → 870 (+5%) |
| SQLite | 1000 | 2 → 1 | 120.56 → 125.40 (+4%) | 120.52 → 125.39 (+4%) | in PHP CPU | 8,053 → 8,342 (+4%) |
| MySQL | 10 | 2 → 1 | 2.55 → 2.87 (+13%) | 2.11 → 2.58 (+23%) | 0.60 → 0.70 (+17%) | 95 → 111 (+16%) |
| MySQL | 100 | 2 → 1 | 14.64 → 15.75 (+8%) | 12.93 → 14.19 (+10%) | 2.00 → 2.30 (+15%) | 828 → 870 (+5%) |
| MySQL | 1000 | 2 → 1 | 129.04 → 150.36 (+17%) | 123.79 → 131.16 (+6%) | 7.00 → 19.10 (+173%) | 8,052 → 8,342 (+4%) |
| PostgreSQL | 10 | 2 → 1 | 2.48 → 2.60 (+5%) | 2.07 → 2.22 (+7%) | 0.50 → 0.40 (-20%) | 96 → 111 (+16%) |
| PostgreSQL | 100 | 2 → 1 | 13.32 → 14.73 (+11%) | 12.29 → 13.00 (+6%) | 1.10 → 2.10 (+91%) | 829 → 870 (+5%) |
| PostgreSQL | 1000 | 2 → 1 | 125.69 → 131.11 (+4%) | 119.47 → 125.46 (+5%) | 7.40 → 7.70 (+4%) | 8,053 → 8,342 (+4%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
