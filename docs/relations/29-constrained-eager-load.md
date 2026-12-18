# 29. Constraining eager loads (where, order, limit per parent)

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `29`)

```php
Classroom::with(['students' => fn ($query) => $query->where('name', 'like', 'Student 1%')->orderBy('name')->limit(2)])->get();
```

The per-parent limit is Eloquent's own `ROW_NUMBER() OVER (PARTITION BY ...)` subquery, joined as a derived table.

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

Stock Eloquent, 2 queries:

```sql
select *
from "classrooms";

select *
from (select *, row_number() over (partition by "students"."classroom_id"
order by "name" asc) as "laravel_row"
from "students"
where "students"."classroom_id" in (1, 2, 3, 4, 5, 6, 7) and "name" like 'Student 1%') as "laravel_table"
where "laravel_row" <= 2
order by "laravel_row";
```

With the package, 1 query:

```sql
select "classrooms".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "classrooms"
left join (select *
from (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5", row_number() over (partition by "students"."classroom_id"
order by "name" asc) as "laravel_row"
from "students"
where "name" like 'Student 1%') as "laravel_table"
where "laravel_row" <= 2
order by "laravel_row") as "ej1" on "ej1"."__ej1_2" = "classrooms"."id"
order by "classrooms"."id" asc, "ej1"."__ej1_1" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/29-constrained-eager-load.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.30 → 1.64 (+26%) | 1.32 → 1.64 (+24%) | in PHP CPU | 43 → 57 (+32%) |
| SQLite | 100 | 2 → 1 | 4.86 → 5.30 (+9%) | 4.86 → 5.24 (+8%) | in PHP CPU | 241 → 256 (+6%) |
| SQLite | 1000 | 2 → 1 | 40.40 → 38.44 (-5%) | 40.48 → 38.56 (-5%) | in PHP CPU | 2,205 → 2,223 (+1%) |
| MySQL | 10 | 2 → 1 | 2.33 → 2.45 (+5%) | 1.62 → 1.70 (+5%) | 0.90 → 0.80 (-11%) | 75 → 85 (+14%) |
| MySQL | 100 | 2 → 1 | 6.89 → 7.31 (+6%) | 4.83 → 5.13 (+6%) | 2.30 → 2.10 (-9%) | 248 → 256 (+3%) |
| MySQL | 1000 | 2 → 1 | 47.19 → 47.53 (+1%) | 38.75 → 35.82 (-8%) | 9.70 → 13.40 (+38%) | 2,205 → 2,223 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 1.90 → 2.47 (+30%) | 1.49 → 1.70 (+14%) | 0.60 → 0.70 (+17%) | 43 → 59 (+37%) |
| PostgreSQL | 100 | 2 → 1 | 5.59 → 6.73 (+20%) | 4.63 → 6.05 (+31%) | 1.10 → 2.20 (+100%) | 241 → 256 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 44.85 → 38.05 (-15%) | 38.09 → 34.21 (-10%) | 6.60 → 4.10 (-38%) | 2,205 → 2,223 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
