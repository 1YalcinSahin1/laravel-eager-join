# 02. Belongs To (nullable foreign key)

[← All relations](../README.md) · Reference: [One to One](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `02`)

```php
Profile::with('student')->get();
```

`profiles.student_id` is nullable, so a profile may have no student: LEFT JOIN.

## Joins

| Relation | Loaded with |
|---|---|
| `student` | LEFT JOIN |

## Models

`Profile::student`

```php
public function student(): BelongsTo
{
    return $this->belongsTo(Student::class);
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Profile`](../../tests/Fixtures/School/Models/Profile.php), [`Student`](../../tests/Fixtures/School/Models/Student.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "profiles";

select *
from "students"
where "students"."id" in (1, 2, 4, 5, 7, 8, 10, 11, 13, 14, 16, 17, 19, 20, 22, 23, 25, 26, 28, 29);
```

With the package, 1 query:

```sql
select "profiles".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "profiles"
left join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5"
from "students") as "ej1" on "ej1"."__ej1_0" = "profiles"."student_id"
order by "profiles"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/02-belongs-to-nullable.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.05 → 1.26 (+20%) | 1.07 → 1.27 (+19%) | in PHP CPU | 43 → 52 (+21%) |
| SQLite | 100 | 2 → 1 | 5.17 → 5.26 (+2%) | 5.18 → 5.28 (+2%) | in PHP CPU | 305 → 324 (+6%) |
| SQLite | 1000 | 2 → 1 | 47.48 → 45.55 (-4%) | 47.46 → 45.58 (-4%) | in PHP CPU | 2,883 → 2,931 (+2%) |
| MySQL | 10 | 2 → 1 | 1.74 → 1.77 (+2%) | 1.38 → 1.63 (+18%) | 0.40 → 0.40 (+0%) | 72 → 80 (+11%) |
| MySQL | 100 | 2 → 1 | 6.61 → 6.35 (-4%) | 5.70 → 5.71 (+0%) | 1.00 → 0.70 (-30%) | 304 → 324 (+6%) |
| MySQL | 1000 | 2 → 1 | 54.16 → 50.72 (-6%) | 49.00 → 48.83 (+0%) | 5.20 → 3.40 (-35%) | 2,883 → 2,931 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 1.73 → 1.88 (+9%) | 1.35 → 1.90 (+41%) | 0.50 → 0.60 (+20%) | 43 → 52 (+21%) |
| PostgreSQL | 100 | 2 → 1 | 6.53 → 6.84 (+5%) | 5.59 → 5.59 (+0%) | 1.00 → 1.30 (+30%) | 305 → 324 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 52.89 → 49.69 (-6%) | 48.97 → 49.16 (+0%) | 4.70 → 3.60 (-23%) | 2,883 → 2,931 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
