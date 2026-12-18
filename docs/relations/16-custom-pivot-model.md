# 16. Many to Many with a custom pivot model

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `16`)

```php
Student::with('enrollmentsWithModel')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `enrollmentsWithModel` | LEFT JOIN |

## Models

`Student::enrollmentsWithModel`

```php
public function enrollmentsWithModel(): BelongsToMany
{
    return $this->belongsToMany(Course::class)
        ->using(Enrollment::class)
        ->withPivot('grade', 'enrolled_at');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Course`](../../tests/Fixtures/School/Models/Course.php), [`Enrollment`](../../tests/Fixtures/School/Models/Enrollment.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students";

select "courses".*, "course_student"."student_id" as "pivot_student_id", "course_student"."course_id" as "pivot_course_id", "course_student"."grade" as "pivot_grade", "course_student"."enrolled_at" as "pivot_enrolled_at"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "course_student"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) and "courses"."deleted_at" is null;
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7", "ej1"."__ej1_8", "ej1"."__ej1_9", "ej1"."__ej1_10"
from "students"
left join (select "courses"."id" as "__ej1_0", "courses"."title" as "__ej1_1", "courses"."description" as "__ej1_2", "courses"."prerequisite_id" as "__ej1_3", "courses"."created_at" as "__ej1_4", "courses"."updated_at" as "__ej1_5", "courses"."deleted_at" as "__ej1_6", "course_student"."student_id" as "__ej1_7", "course_student"."course_id" as "__ej1_8", "course_student"."grade" as "__ej1_9", "course_student"."enrolled_at" as "__ej1_10"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "courses"."deleted_at" is null) as "ej1" on "ej1"."__ej1_7" = "students"."id"
order by "students"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/16-custom-pivot-model.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 2.08 → 2.39 (+15%) | 2.11 → 2.41 (+14%) | in PHP CPU | 130 → 149 (+15%) |
| SQLite | 100 | 2 → 1 | 12.62 → 13.36 (+6%) | 12.72 → 13.40 (+5%) | in PHP CPU | 1,098 → 1,138 (+4%) |
| SQLite | 1000 | 2 → 1 | 124.05 → 126.16 (+2%) | 123.90 → 127.03 (+3%) | in PHP CPU | 10,675 → 10,884 (+2%) |
| MySQL | 10 | 2 → 1 | 2.80 → 3.00 (+7%) | 2.32 → 2.48 (+7%) | 0.60 → 0.70 (+17%) | 130 → 150 (+16%) |
| MySQL | 100 | 2 → 1 | 14.43 → 14.88 (+3%) | 12.78 → 13.08 (+2%) | 1.80 → 2.00 (+11%) | 1,103 → 1,143 (+4%) |
| MySQL | 1000 | 2 → 1 | 149.10 → 136.27 (-9%) | 124.76 → 122.71 (-2%) | 25.70 → 14.60 (-43%) | 10,747 → 10,936 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 3.32 → 3.34 (+1%) | 2.28 → 2.48 (+9%) | 1.20 → 1.00 (-17%) | 130 → 150 (+15%) |
| PostgreSQL | 100 | 2 → 1 | 14.13 → 16.00 (+13%) | 12.55 → 13.17 (+5%) | 1.70 → 2.90 (+71%) | 1,103 → 1,143 (+4%) |
| PostgreSQL | 1000 | 2 → 1 | 129.12 → 127.32 (-1%) | 122.47 → 121.35 (-1%) | 7.10 → 7.00 (-1%) | 10,727 → 10,936 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
