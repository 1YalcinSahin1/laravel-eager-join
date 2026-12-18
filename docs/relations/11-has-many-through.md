# 11. Has Many Through

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `11`)

```php
School::with('students')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `students` | LEFT JOIN |

## Models

`School::students`

```php
public function students(): HasManyThrough
{
    return $this->hasManyThrough(Student::class, Classroom::class);
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`School`](../../tests/Fixtures/School/Models/School.php), [`Classroom`](../../tests/Fixtures/School/Models/Classroom.php), [`Student`](../../tests/Fixtures/School/Models/Student.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "schools";

select "students".*, "classrooms"."school_id" as "laravel_through_key"
from "students"
inner join "classrooms" on "classrooms"."id" = "students"."classroom_id"
where "classrooms"."school_id" in (1, 2, 3);
```

With the package, 1 query:

```sql
select "schools".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6"
from "schools"
left join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5", "classrooms"."school_id" as "__ej1_6"
from "students"
inner join "classrooms" on "classrooms"."id" = "students"."classroom_id") as "ej1" on "ej1"."__ej1_6" = "schools"."id"
order by "schools"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/11-has-many-through.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 2.93 → 3.52 (+20%) | 2.94 → 3.45 (+17%) | in PHP CPU | 139 → 161 (+16%) |
| SQLite | 100 | 2 → 1 | 20.21 → 22.97 (+14%) | 20.35 → 22.97 (+13%) | in PHP CPU | 1,181 → 1,251 (+6%) |
| SQLite | 1000 | 2 → 1 | 198.25 → 225.86 (+14%) | 205.61 → 229.35 (+12%) | in PHP CPU | 11,467 → 12,025 (+5%) |
| MySQL | 10 | 2 → 1 | 3.74 → 4.64 (+24%) | 3.24 → 3.71 (+15%) | 0.80 → 1.00 (+25%) | 139 → 161 (+16%) |
| MySQL | 100 | 2 → 1 | 23.49 → 27.29 (+16%) | 20.65 → 25.46 (+23%) | 3.10 → 4.80 (+55%) | 1,181 → 1,251 (+6%) |
| MySQL | 1000 | 2 → 1 | 207.75 → 249.44 (+20%) | 197.46 → 215.11 (+9%) | 11.50 → 35.70 (+210%) | 11,466 → 12,025 (+5%) |
| PostgreSQL | 10 | 2 → 1 | 3.57 → 4.62 (+29%) | 2.95 → 3.48 (+18%) | 0.60 → 1.20 (+100%) | 139 → 161 (+16%) |
| PostgreSQL | 100 | 2 → 1 | 22.92 → 24.81 (+8%) | 20.66 → 22.45 (+9%) | 2.80 → 3.10 (+11%) | 1,181 → 1,251 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 214.75 → 237.98 (+11%) | 200.71 → 217.95 (+9%) | 11.50 → 19.40 (+69%) | 11,467 → 12,025 (+5%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
