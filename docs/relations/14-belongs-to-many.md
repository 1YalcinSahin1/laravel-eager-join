# 14. Many to Many

[← All relations](../README.md) · Reference: [Many to Many](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `14`)

```php
Student::with('courses')->get();
```

Soft deleted courses stay out, because the relation query keeps its global scopes.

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
where "course_student"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) and "courses"."deleted_at" is null;
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7", "ej1"."__ej1_8"
from "students"
left join (select "courses"."id" as "__ej1_0", "courses"."title" as "__ej1_1", "courses"."description" as "__ej1_2", "courses"."prerequisite_id" as "__ej1_3", "courses"."created_at" as "__ej1_4", "courses"."updated_at" as "__ej1_5", "courses"."deleted_at" as "__ej1_6", "course_student"."student_id" as "__ej1_7", "course_student"."course_id" as "__ej1_8"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "courses"."deleted_at" is null) as "ej1" on "ej1"."__ej1_7" = "students"."id"
order by "students"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/14-belongs-to-many.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 2.02 → 2.45 (+21%) | 2.04 → 2.48 (+21%) | in PHP CPU | 121 → 139 (+15%) |
| SQLite | 100 | 2 → 1 | 13.28 → 14.05 (+6%) | 13.27 → 13.91 (+5%) | in PHP CPU | 1,014 → 1,048 (+3%) |
| SQLite | 1000 | 2 → 1 | 127.19 → 129.45 (+2%) | 127.60 → 130.15 (+2%) | in PHP CPU | 9,844 → 9,995 (+2%) |
| MySQL | 10 | 2 → 1 | 2.78 → 3.00 (+8%) | 2.33 → 2.50 (+7%) | 0.70 → 0.60 (-14%) | 120 → 140 (+16%) |
| MySQL | 100 | 2 → 1 | 14.60 → 15.07 (+3%) | 12.99 → 13.33 (+3%) | 1.80 → 1.90 (+6%) | 1,014 → 1,048 (+3%) |
| MySQL | 1000 | 2 → 1 | 150.59 → 138.90 (-8%) | 127.26 → 126.25 (-1%) | 24.40 → 13.40 (-45%) | 9,863 → 9,995 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 3.41 → 3.38 (-1%) | 2.37 → 2.55 (+8%) | 1.20 → 1.00 (-17%) | 121 → 140 (+16%) |
| PostgreSQL | 100 | 2 → 1 | 14.70 → 16.40 (+12%) | 13.08 → 13.57 (+4%) | 1.60 → 2.90 (+81%) | 1,014 → 1,048 (+3%) |
| PostgreSQL | 1000 | 2 → 1 | 137.64 → 131.84 (-4%) | 129.91 → 131.86 (+2%) | 7.40 → 6.60 (-11%) | 9,844 → 9,995 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
