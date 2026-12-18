# 38. withCount() inside an eager load

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `38`)

```php
Student::with(['courses' => fn ($query) => $query->withCount('students')])->get();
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

select "courses".*, (select count(*)
from "students"
inner join "course_student" on "students"."id" = "course_student"."student_id"
where "courses"."id" = "course_student"."course_id") as "students_count", "course_student"."student_id" as "pivot_student_id", "course_student"."course_id" as "pivot_course_id"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "course_student"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) and "courses"."deleted_at" is null;
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7", "ej1"."__ej1_8", "ej1"."__ej1_9"
from "students"
left join (select "courses"."id" as "__ej1_0", "courses"."title" as "__ej1_1", "courses"."description" as "__ej1_2", "courses"."prerequisite_id" as "__ej1_3", "courses"."created_at" as "__ej1_4", "courses"."updated_at" as "__ej1_5", "courses"."deleted_at" as "__ej1_6", (select count(*)
from "students"
inner join "course_student" on "students"."id" = "course_student"."student_id"
where "courses"."id" = "course_student"."course_id") as "__ej1_7", "course_student"."student_id" as "__ej1_8", "course_student"."course_id" as "__ej1_9"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "courses"."deleted_at" is null) as "ej1" on "ej1"."__ej1_8" = "students"."id"
order by "students"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/38-related-with-count.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 2.39 → 2.74 (+15%) | 2.39 → 2.75 (+15%) | in PHP CPU | 122 → 142 (+16%) |
| SQLite | 100 | 2 → 1 | 14.04 → 14.76 (+5%) | 14.00 → 14.77 (+6%) | in PHP CPU | 1,016 → 1,051 (+3%) |
| SQLite | 1000 | 2 → 1 | 138.57 → 139.15 (+0%) | 144.80 → 139.98 (-3%) | in PHP CPU | 9,845 → 9,998 (+2%) |
| MySQL | 10 | 2 → 1 | 3.69 → 3.77 (+2%) | 2.68 → 2.75 (+2%) | 1.10 → 1.20 (+9%) | 122 → 142 (+16%) |
| MySQL | 100 | 2 → 1 | 18.66 → 19.29 (+3%) | 13.75 → 14.15 (+3%) | 5.00 → 5.40 (+8%) | 1,015 → 1,050 (+3%) |
| MySQL | 1000 | 2 → 1 | 183.01 → 188.93 (+3%) | 129.50 → 126.95 (-2%) | 54.90 → 62.20 (+13%) | 9,865 → 9,997 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 4.03 → 4.19 (+4%) | 3.34 → 2.90 (-13%) | 1.70 → 1.40 (-18%) | 122 → 142 (+16%) |
| PostgreSQL | 100 | 2 → 1 | 19.27 → 19.60 (+2%) | 14.24 → 14.59 (+2%) | 5.40 → 5.60 (+4%) | 1,016 → 1,051 (+3%) |
| PostgreSQL | 1000 | 2 → 1 | 156.44 → 156.31 (+0%) | 134.45 → 133.82 (+0%) | 25.90 → 29.80 (+15%) | 9,845 → 9,998 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
