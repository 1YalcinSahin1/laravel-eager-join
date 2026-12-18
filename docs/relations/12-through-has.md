# 12. Has Many Through with through()->has()

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `12`)

```php
School::with('studentsViaThrough')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `studentsViaThrough` | LEFT JOIN |

## Models

`School::studentsViaThrough`

```php
public function studentsViaThrough(): HasManyThrough
{
    return $this->through('classrooms')->has('students');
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

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/12-through-has.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 2.77 → 3.40 (+23%) | 2.77 → 3.41 (+23%) | in PHP CPU | 139 → 161 (+16%) |
| SQLite | 100 | 2 → 1 | 20.26 → 23.80 (+17%) | 20.27 → 23.38 (+15%) | in PHP CPU | 1,181 → 1,251 (+6%) |
| SQLite | 1000 | 2 → 1 | 199.95 → 226.17 (+13%) | 203.58 → 226.53 (+11%) | in PHP CPU | 11,467 → 12,025 (+5%) |
| MySQL | 10 | 2 → 1 | 3.66 → 4.46 (+22%) | 3.06 → 3.67 (+20%) | 0.80 → 1.10 (+38%) | 139 → 161 (+16%) |
| MySQL | 100 | 2 → 1 | 23.19 → 26.28 (+13%) | 20.47 → 22.46 (+10%) | 2.90 → 4.10 (+41%) | 1,181 → 1,251 (+6%) |
| MySQL | 1000 | 2 → 1 | 208.89 → 260.65 (+25%) | 205.41 → 220.46 (+7%) | 11.90 → 37.40 (+214%) | 11,466 → 12,025 (+5%) |
| PostgreSQL | 10 | 2 → 1 | 3.83 → 4.83 (+26%) | 3.14 → 3.63 (+16%) | 0.80 → 1.40 (+75%) | 139 → 161 (+16%) |
| PostgreSQL | 100 | 2 → 1 | 23.40 → 24.87 (+6%) | 21.36 → 22.18 (+4%) | 2.70 → 3.00 (+11%) | 1,181 → 1,251 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 213.29 → 234.43 (+10%) | 207.16 → 214.96 (+4%) | 11.40 → 19.30 (+69%) | 11,467 → 12,025 (+5%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
