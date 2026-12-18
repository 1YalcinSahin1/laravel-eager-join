# 27. Related models with soft deletes

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `27`)

```php
Student::with(['courses' => fn ($query) => $query->withTrashed()])->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `courses` | LEFT JOIN |

## Models

`Student::courses`

```php
public function courses(): BelongsToMany
{
    return $this->belongsToMany(Course::class);
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Course`](../../tests/Fixtures/School/Models/Course.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students";

select "courses".*, "course_student"."student_id" as "pivot_student_id", "course_student"."course_id" as "pivot_course_id"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "course_student"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30);
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7", "ej1"."__ej1_8"
from "students"
left join (select "courses"."id" as "__ej1_0", "courses"."title" as "__ej1_1", "courses"."description" as "__ej1_2", "courses"."prerequisite_id" as "__ej1_3", "courses"."created_at" as "__ej1_4", "courses"."updated_at" as "__ej1_5", "courses"."deleted_at" as "__ej1_6", "course_student"."student_id" as "__ej1_7", "course_student"."course_id" as "__ej1_8"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id") as "ej1" on "ej1"."__ej1_7" = "students"."id"
order by "students"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/27-soft-deletes.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 2.03 → 2.47 (+21%) | 2.09 → 2.53 (+21%) | in PHP CPU | 126 → 144 (+14%) |
| SQLite | 100 | 2 → 1 | 13.61 → 14.57 (+7%) | 13.61 → 14.76 (+8%) | in PHP CPU | 1,084 → 1,118 (+3%) |
| SQLite | 1000 | 2 → 1 | 137.23 → 139.66 (+2%) | 137.26 → 139.95 (+2%) | in PHP CPU | 10,560 → 10,718 (+1%) |
| MySQL | 10 | 2 → 1 | 2.91 → 3.20 (+10%) | 2.38 → 2.66 (+12%) | 0.60 → 0.70 (+17%) | 126 → 144 (+15%) |
| MySQL | 100 | 2 → 1 | 15.93 → 16.13 (+1%) | 14.23 → 14.25 (+0%) | 1.90 → 2.00 (+5%) | 1,084 → 1,118 (+3%) |
| MySQL | 1000 | 2 → 1 | 145.82 → 150.37 (+3%) | 136.37 → 136.91 (+0%) | 10.00 → 14.00 (+40%) | 10,559 → 10,718 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 4.08 → 3.66 (-10%) | 2.63 → 3.60 (+37%) | 1.10 → 1.20 (+9%) | 126 → 145 (+15%) |
| PostgreSQL | 100 | 2 → 1 | 15.88 → 16.95 (+7%) | 14.24 → 14.29 (+0%) | 1.70 → 2.90 (+71%) | 1,084 → 1,118 (+3%) |
| PostgreSQL | 1000 | 2 → 1 | 144.04 → 144.93 (+1%) | 141.29 → 140.88 (+0%) | 7.00 → 6.70 (-4%) | 10,560 → 10,718 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
