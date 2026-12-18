# 31. withWhereHas()

[← All relations](../README.md) · Reference: [Bonus: querying relationship existence](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `31`)

```php
Classroom::withWhereHas('students', fn ($query) => $query->where('name', 'like', '%5%'))->get();
```

Only classrooms with a matching student are returned anyway, so the students are INNER JOINed.

## Joins

| Relation | Loaded with |
|---|---|
| `students` | INNER JOIN |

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
from "classrooms"
where exists (select *
from "students"
where "classrooms"."id" = "students"."classroom_id" and "name" like '%5%');

select *
from "students"
where "students"."classroom_id" in (2, 4, 7) and "name" like '%5%';
```

With the package, 1 query:

```sql
select "classrooms".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "classrooms"
inner join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5"
from "students"
where "name" like '%5%') as "ej1" on "ej1"."__ej1_2" = "classrooms"."id"
where exists (select *
from "students"
where "classrooms"."id" = "students"."classroom_id" and "name" like '%5%')
order by "classrooms"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/31-with-where-has.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.07 → 1.29 (+20%) | 1.09 → 1.29 (+19%) | in PHP CPU | 40 → 47 (+18%) |
| SQLite | 100 | 2 → 1 | 3.83 → 4.09 (+7%) | 3.84 → 4.09 (+7%) | in PHP CPU | 199 → 222 (+12%) |
| SQLite | 1000 | 2 → 1 | 39.05 → 39.10 (+0%) | 39.05 → 39.10 (+0%) | in PHP CPU | 2,242 → 2,369 (+6%) |
| MySQL | 10 | 2 → 1 | 1.94 → 1.94 (+0%) | 1.37 → 1.43 (+4%) | 0.80 → 0.60 (-25%) | 68 → 84 (+23%) |
| MySQL | 100 | 2 → 1 | 5.99 → 6.01 (+0%) | 4.11 → 4.23 (+3%) | 2.00 → 2.00 (+0%) | 199 → 222 (+12%) |
| MySQL | 1000 | 2 → 1 | 47.63 → 57.92 (+22%) | 39.02 → 40.83 (+5%) | 8.70 → 18.80 (+116%) | 2,242 → 2,369 (+6%) |
| PostgreSQL | 10 | 2 → 1 | 1.91 → 2.07 (+8%) | 1.33 → 1.44 (+8%) | 0.60 → 0.60 (+0%) | 40 → 48 (+22%) |
| PostgreSQL | 100 | 2 → 1 | 5.02 → 5.11 (+2%) | 4.01 → 4.10 (+2%) | 1.00 → 1.20 (+20%) | 199 → 222 (+12%) |
| PostgreSQL | 1000 | 2 → 1 | 42.35 → 43.03 (+2%) | 37.40 → 38.28 (+2%) | 5.50 → 5.30 (-4%) | 2,242 → 2,369 (+6%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
