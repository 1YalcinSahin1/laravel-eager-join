# 15. Many to Many with pivot columns, timestamps and a custom accessor

[← All relations](../README.md) · Reference: [Bonus: pivot columns](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `15`)

```php
Student::with('enrollments')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `enrollments` | LEFT JOIN |

## Models

`Student::enrollments`

```php
public function enrollments(): BelongsToMany
{
    return $this->belongsToMany(Course::class)
        ->withPivot('grade', 'enrolled_at')
        ->withTimestamps()
        ->as('enrollment');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Course`](../../tests/Fixtures/School/Models/Course.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students";

select "courses".*, "course_student"."student_id" as "pivot_student_id", "course_student"."course_id" as "pivot_course_id", "course_student"."grade" as "pivot_grade", "course_student"."enrolled_at" as "pivot_enrolled_at", "course_student"."created_at" as "pivot_created_at", "course_student"."updated_at" as "pivot_updated_at"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "course_student"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) and "courses"."deleted_at" is null;
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7", "ej1"."__ej1_8", "ej1"."__ej1_9", "ej1"."__ej1_10", "ej1"."__ej1_11", "ej1"."__ej1_12"
from "students"
left join (select "courses"."id" as "__ej1_0", "courses"."title" as "__ej1_1", "courses"."description" as "__ej1_2", "courses"."prerequisite_id" as "__ej1_3", "courses"."created_at" as "__ej1_4", "courses"."updated_at" as "__ej1_5", "courses"."deleted_at" as "__ej1_6", "course_student"."student_id" as "__ej1_7", "course_student"."course_id" as "__ej1_8", "course_student"."grade" as "__ej1_9", "course_student"."enrolled_at" as "__ej1_10", "course_student"."created_at" as "__ej1_11", "course_student"."updated_at" as "__ej1_12"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "courses"."deleted_at" is null) as "ej1" on "ej1"."__ej1_7" = "students"."id"
order by "students"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/15-pivot-columns.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 3.04 → 3.45 (+14%) | 3.05 → 3.47 (+14%) | in PHP CPU | 138 → 158 (+15%) |
| SQLite | 100 | 2 → 1 | 22.69 → 23.48 (+3%) | 22.59 → 23.52 (+4%) | in PHP CPU | 1,170 → 1,217 (+4%) |
| SQLite | 1000 | 2 → 1 | 222.46 → 224.89 (+1%) | 222.31 → 229.09 (+3%) | in PHP CPU | 11,392 → 11,659 (+2%) |
| MySQL | 10 | 2 → 1 | 3.78 → 4.22 (+11%) | 3.33 → 3.66 (+10%) | 0.60 → 0.60 (+0%) | 138 → 159 (+15%) |
| MySQL | 100 | 2 → 1 | 24.14 → 24.98 (+3%) | 22.41 → 22.98 (+3%) | 1.90 → 2.20 (+16%) | 1,175 → 1,222 (+4%) |
| MySQL | 1000 | 2 → 1 | 249.98 → 233.70 (-7%) | 223.15 → 218.84 (-2%) | 26.60 → 16.20 (-39%) | 11,463 → 11,730 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 4.64 → 4.98 (+7%) | 3.55 → 4.18 (+18%) | 1.20 → 1.30 (+8%) | 138 → 159 (+15%) |
| PostgreSQL | 100 | 2 → 1 | 24.54 → 27.40 (+12%) | 22.79 → 23.82 (+5%) | 1.90 → 3.00 (+58%) | 1,175 → 1,222 (+4%) |
| PostgreSQL | 1000 | 2 → 1 | 231.08 → 229.96 (+0%) | 230.62 → 223.40 (-3%) | 8.10 → 7.60 (-6%) | 11,444 → 11,730 (+3%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
