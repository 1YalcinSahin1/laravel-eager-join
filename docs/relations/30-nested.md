# 30. Nested eager loading

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `30`)

```php
School::with('classrooms.students.courses')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `classrooms` | LEFT JOIN |
| `classrooms.students` | LEFT JOIN |
| `classrooms.students.courses` | LEFT JOIN |

## Models

`School::classrooms`

```php
public function classrooms(): HasMany
{
    return $this->hasMany(Classroom::class);
}
```

`Classroom::students`

```php
public function students(): HasMany
{
    return $this->hasMany(Student::class);
}
```

`Student::courses`

```php
public function courses(): BelongsToMany
{
    return $this->belongsToMany(Course::class);
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`School`](../../tests/Fixtures/School/Models/School.php), [`Classroom`](../../tests/Fixtures/School/Models/Classroom.php), [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Course`](../../tests/Fixtures/School/Models/Course.php)

## SQL

Stock Eloquent, 4 queries:

```sql
select *
from "schools";

select *
from "classrooms"
where "classrooms"."school_id" in (1, 2, 3);

select *
from "students"
where "students"."classroom_id" in (1, 2, 3, 4, 5, 6);

select "courses".*, "course_student"."student_id" as "pivot_student_id", "course_student"."course_id" as "pivot_course_id"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "course_student"."student_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24) and "courses"."deleted_at" is null;
```

With the package, 1 query:

```sql
select "schools".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej2"."__ej2_0", "ej2"."__ej2_1", "ej2"."__ej2_2", "ej2"."__ej2_3", "ej2"."__ej2_4", "ej2"."__ej2_5", "ej3"."__ej3_0", "ej3"."__ej3_1", "ej3"."__ej3_2", "ej3"."__ej3_3", "ej3"."__ej3_4", "ej3"."__ej3_5", "ej3"."__ej3_6", "ej3"."__ej3_7", "ej3"."__ej3_8"
from "schools"
left join (select "classrooms"."id" as "__ej1_0", "classrooms"."school_id" as "__ej1_1", "classrooms"."name" as "__ej1_2", "classrooms"."capacity" as "__ej1_3", "classrooms"."created_at" as "__ej1_4", "classrooms"."updated_at" as "__ej1_5"
from "classrooms") as "ej1" on "ej1"."__ej1_1" = "schools"."id"
left join (select "students"."id" as "__ej2_0", "students"."name" as "__ej2_1", "students"."classroom_id" as "__ej2_2", "students"."mentor_id" as "__ej2_3", "students"."created_at" as "__ej2_4", "students"."updated_at" as "__ej2_5"
from "students") as "ej2" on "ej2"."__ej2_2" = "ej1"."__ej1_0"
left join (select "courses"."id" as "__ej3_0", "courses"."title" as "__ej3_1", "courses"."description" as "__ej3_2", "courses"."prerequisite_id" as "__ej3_3", "courses"."created_at" as "__ej3_4", "courses"."updated_at" as "__ej3_5", "courses"."deleted_at" as "__ej3_6", "course_student"."student_id" as "__ej3_7", "course_student"."course_id" as "__ej3_8"
from "courses"
inner join "course_student" on "courses"."id" = "course_student"."course_id"
where "courses"."deleted_at" is null) as "ej3" on "ej3"."__ej3_7" = "ej2"."__ej2_0"
order by "schools"."id" asc, "ej1"."__ej1_0" asc, "ej2"."__ej2_0" asc, "ej3"."__ej3_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/30-nested.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 4 → 1 | 13.08 → 32.45 (+148%) | 13.01 → 32.48 (+150%) | in PHP CPU | 921 → 960 (+4%) |
| SQLite | 100 | 4 → 1 | 116.45 → 136.66 (+17%) | 119.39 → 137.55 (+15%) | in PHP CPU | 8,469 → 8,608 (+2%) |
| SQLite | 1000 | 4 → 1 | 1,232.63 → 1,296.57 (+5%) | 1,252.42 → 1,309.84 (+5%) | in PHP CPU | 83,573 → 84,983 (+2%) |
| MySQL | 10 | 4 → 1 | 15.49 → 15.69 (+1%) | 13.40 → 13.70 (+2%) | 2.20 → 2.20 (+0%) | 920 → 960 (+4%) |
| MySQL | 100 | 4 → 1 | 141.49 → 131.26 (-7%) | 115.85 → 116.48 (+1%) | 26.60 → 15.60 (-41%) | 8,488 → 8,608 (+1%) |
| MySQL | 1000 | 4 → 1 | 1,281.63 → 1,451.74 (+13%) | 1,244.10 → 1,310.06 (+5%) | 53.30 → 153.60 (+188%) | 83,760 → 84,982 (+1%) |
| PostgreSQL | 10 | 4 → 1 | 16.57 → 16.01 (-3%) | 13.88 → 13.97 (+1%) | 2.20 → 2.40 (+9%) | 921 → 960 (+4%) |
| PostgreSQL | 100 | 4 → 1 | 123.95 → 129.03 (+4%) | 117.74 → 117.14 (-1%) | 7.70 → 12.50 (+62%) | 8,469 → 8,608 (+2%) |
| PostgreSQL | 1000 | 4 → 1 | 1,275.46 → 1,320.88 (+4%) | 1,249.32 → 1,269.28 (+2%) | 58.30 → 73.70 (+26%) | 83,573 → 84,983 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
