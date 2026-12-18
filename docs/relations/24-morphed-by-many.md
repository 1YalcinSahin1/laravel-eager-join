# 24. Many to Many (Polymorphic), inverse

[← All relations](../README.md) · Reference: [Polymorphic Many to Many](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `24`)

```php
Event::with('students', 'teachers')->get();
```

Two sibling to-many joins would multiply rows (students x teachers). With `to_many.max_per_query = 1` the second one loads with its own query.

## Joins

| Relation | Loaded with |
|---|---|
| `students` | LEFT JOIN |
| `teachers` | a separate query (stock Eloquent) |

## Models

`Event::students`

```php
public function students(): MorphToMany
{
    return $this->morphedByMany(Student::class, 'participant', 'attendees');
}
```

`Event::teachers`

```php
public function teachers(): MorphToMany
{
    return $this->morphedByMany(Teacher::class, 'participant', 'attendees');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Event`](../../tests/Fixtures/School/Models/Event.php), [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Teacher`](../../tests/Fixtures/School/Models/Teacher.php)

## SQL

Stock Eloquent, 3 queries:

```sql
select *
from "events";

select "students".*, "attendees"."event_id" as "pivot_event_id", "attendees"."participant_id" as "pivot_participant_id", "attendees"."participant_type" as "pivot_participant_type"
from "students"
inner join "attendees" on "students"."id" = "attendees"."participant_id"
where "attendees"."event_id" in (1, 2, 3) and "attendees"."participant_type" = 'student';

select "teachers".*, "attendees"."event_id" as "pivot_event_id", "attendees"."participant_id" as "pivot_participant_id", "attendees"."participant_type" as "pivot_participant_type"
from "teachers"
inner join "attendees" on "teachers"."id" = "attendees"."participant_id"
where "attendees"."event_id" in (1, 2, 3) and "attendees"."participant_type" = 'teacher';
```

With the package, 2 queries:

```sql
select "events".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7", "ej1"."__ej1_8"
from "events"
left join (select "students"."id" as "__ej1_0", "students"."name" as "__ej1_1", "students"."classroom_id" as "__ej1_2", "students"."mentor_id" as "__ej1_3", "students"."created_at" as "__ej1_4", "students"."updated_at" as "__ej1_5", "attendees"."event_id" as "__ej1_6", "attendees"."participant_id" as "__ej1_7", "attendees"."participant_type" as "__ej1_8"
from "students"
inner join "attendees" on "students"."id" = "attendees"."participant_id"
where "attendees"."participant_type" = 'student') as "ej1" on "ej1"."__ej1_6" = "events"."id"
order by "events"."id" asc, "ej1"."__ej1_0" asc;

select "teachers".*, "attendees"."event_id" as "pivot_event_id", "attendees"."participant_id" as "pivot_participant_id", "attendees"."participant_type" as "pivot_participant_type"
from "teachers"
inner join "attendees" on "teachers"."id" = "attendees"."participant_id"
where "attendees"."event_id" in (1, 2, 3) and "attendees"."participant_type" = 'teacher';
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/24-morphed-by-many.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 3 → 2 | 6.74 → 7.41 (+10%) | 6.77 → 7.43 (+10%) | in PHP CPU | 334 → 354 (+6%) |
| SQLite | 100 | 3 → 2 | 48.46 → 52.88 (+9%) | 48.51 → 52.90 (+9%) | in PHP CPU | 3,150 → 3,208 (+2%) |
| SQLite | 1000 | 3 → 2 | 410.63 → 652.42 (+59%) | 411.77 → 653.05 (+59%) | in PHP CPU | 26,795 → 27,214 (+2%) |
| MySQL | 10 | 3 → 2 | 7.54 → 8.23 (+9%) | 6.20 → 6.81 (+10%) | 1.40 → 1.60 (+14%) | 333 → 354 (+6%) |
| MySQL | 100 | 3 → 2 | 57.10 → 58.80 (+3%) | 51.87 → 50.30 (-3%) | 8.60 → 8.70 (+1%) | 3,150 → 3,207 (+2%) |
| MySQL | 1000 | 3 → 2 | 446.89 → 468.05 (+5%) | 425.47 → 429.80 (+1%) | 28.10 → 43.30 (+54%) | 26,794 → 27,213 (+2%) |
| PostgreSQL | 10 | 3 → 2 | 8.19 → 9.39 (+15%) | 6.15 → 6.95 (+13%) | 2.00 → 2.40 (+20%) | 334 → 354 (+6%) |
| PostgreSQL | 100 | 3 → 2 | 50.89 → 52.90 (+4%) | 47.16 → 48.67 (+3%) | 4.00 → 4.40 (+10%) | 3,149 → 3,206 (+2%) |
| PostgreSQL | 1000 | 3 → 2 | 423.70 → 427.56 (+1%) | 419.44 → 412.71 (-2%) | 17.40 → 17.90 (+3%) | 26,795 → 27,214 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
