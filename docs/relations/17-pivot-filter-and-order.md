# 17. Filtering and ordering by pivot columns

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `17`)

```php
Student::with('gradedCourses')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `gradedCourses` | LEFT JOIN |

## Models

`Student::gradedCourses`

```php
public function gradedCourses(): BelongsToMany
{
    return $this->belongsToMany(Course::class)
        ->withPivot('grade')
        ->wherePivotNotNull('grade')
        ->orderByPivot('grade', 'desc');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Course`](../../tests/Fixtures/School/Models/Course.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students";

select "courses".*, "course_student"."student_id" as "pivot_student_id", "course_student"."course_id" as "pivot_course_id", "course_student"."grade" as "pivot_grade"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "course_student"."grade" is not null and "course_student"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) and "courses"."deleted_at" is null
order by "course_student"."grade" desc;
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7", "ej1"."__ej1_8", "ej1"."__ej1_9"
from "students"
left join (select "courses"."id" as "__ej1_0", "courses"."title" as "__ej1_1", "courses"."description" as "__ej1_2", "courses"."prerequisite_id" as "__ej1_3", "courses"."created_at" as "__ej1_4", "courses"."updated_at" as "__ej1_5", "courses"."deleted_at" as "__ej1_6", "course_student"."student_id" as "__ej1_7", "course_student"."course_id" as "__ej1_8", "course_student"."grade" as "__ej1_9"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "course_student"."grade" is not null and "courses"."deleted_at" is null
order by "course_student"."grade" desc) as "ej1" on "ej1"."__ej1_7" = "students"."id"
order by "students"."id" asc, "ej1"."__ej1_9" desc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/17-pivot-filter-and-order.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.91 → 2.28 (+20%) | 1.91 → 2.30 (+20%) | in PHP CPU | 106 → 124 (+17%) |
| SQLite | 100 | 2 → 1 | 10.92 → 11.31 (+4%) | 10.90 → 11.34 (+4%) | in PHP CPU | 811 → 837 (+3%) |
| SQLite | 1000 | 2 → 1 | 106.70 → 105.28 (-1%) | 106.65 → 105.18 (-1%) | in PHP CPU | 7,760 → 7,877 (+2%) |
| MySQL | 10 | 2 → 1 | 3.01 → 3.01 (+0%) | 2.38 → 2.51 (+6%) | 0.70 → 0.70 (+0%) | 106 → 125 (+18%) |
| MySQL | 100 | 2 → 1 | 13.46 → 13.47 (+0%) | 11.57 → 11.61 (+0%) | 2.00 → 2.00 (+0%) | 816 → 843 (+3%) |
| MySQL | 1000 | 2 → 1 | 132.97 → 117.29 (-12%) | 106.38 → 106.58 (+0%) | 27.40 → 13.20 (-52%) | 7,811 → 7,930 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 3.16 → 3.18 (+1%) | 2.17 → 2.42 (+12%) | 1.00 → 0.80 (-20%) | 106 → 125 (+18%) |
| PostgreSQL | 100 | 2 → 1 | 12.89 → 14.01 (+9%) | 11.11 → 11.23 (+1%) | 1.80 → 3.00 (+67%) | 816 → 844 (+3%) |
| PostgreSQL | 1000 | 2 → 1 | 112.17 → 108.67 (-3%) | 105.40 → 102.39 (-3%) | 7.10 → 6.70 (-6%) | 7,812 → 7,930 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
