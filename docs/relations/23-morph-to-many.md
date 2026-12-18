# 23. Many to Many (Polymorphic)

[← All relations](../README.md) · Reference: [Polymorphic Many to Many](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `23`)

```php
Student::with('events')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `events` | LEFT JOIN |

## Models

`Student::events`

```php
public function events(): MorphToMany
{
    return $this->morphToMany(Event::class, 'participant', 'attendees');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Student`](../../tests/Fixtures/School/Models/Student.php), [`Event`](../../tests/Fixtures/School/Models/Event.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "students";

select "events".*, "attendees"."participant_id" as "pivot_participant_id", "attendees"."event_id" as "pivot_event_id", "attendees"."participant_type" as "pivot_participant_type"
from "events"
inner join "attendees" on "events"."id" = "attendees"."event_id"
where "attendees"."participant_id" in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30) and "attendees"."participant_type" = 'student';
```

With the package, 1 query:

```sql
select "students".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7"
from "students"
left join (select "events"."id" as "__ej1_0", "events"."title" as "__ej1_1", "events"."date" as "__ej1_2", "events"."created_at" as "__ej1_3", "events"."updated_at" as "__ej1_4", "attendees"."participant_id" as "__ej1_5", "attendees"."event_id" as "__ej1_6", "attendees"."participant_type" as "__ej1_7"
from "events"
inner join "attendees" on "events"."id" = "attendees"."event_id"
where "attendees"."participant_type" = 'student') as "ej1" on "ej1"."__ej1_5" = "students"."id"
order by "students"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/23-morph-to-many.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.33 → 1.67 (+25%) | 1.34 → 1.68 (+25%) | in PHP CPU | 51 → 66 (+30%) |
| SQLite | 100 | 2 → 1 | 6.04 → 6.68 (+10%) | 6.07 → 6.68 (+10%) | in PHP CPU | 366 → 383 (+5%) |
| SQLite | 1000 | 2 → 1 | 56.72 → 82.01 (+45%) | 56.81 → 82.07 (+44%) | in PHP CPU | 3,513 → 3,544 (+1%) |
| MySQL | 10 | 2 → 1 | 2.20 → 2.22 (+1%) | 1.64 → 1.75 (+7%) | 0.60 → 0.60 (+0%) | 75 → 85 (+14%) |
| MySQL | 100 | 2 → 1 | 8.17 → 8.01 (-2%) | 6.70 → 6.57 (-2%) | 1.80 → 1.40 (-22%) | 366 → 383 (+5%) |
| MySQL | 1000 | 2 → 1 | 65.75 → 62.31 (-5%) | 58.15 → 54.28 (-7%) | 7.20 → 7.90 (+10%) | 3,513 → 3,544 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 2.22 → 2.38 (+7%) | 1.55 → 1.70 (+9%) | 0.80 → 0.60 (-25%) | 51 → 68 (+35%) |
| PostgreSQL | 100 | 2 → 1 | 7.58 → 8.13 (+7%) | 6.33 → 6.38 (+1%) | 1.20 → 1.80 (+50%) | 366 → 383 (+5%) |
| PostgreSQL | 1000 | 2 → 1 | 60.53 → 55.57 (-8%) | 55.71 → 52.44 (-6%) | 5.30 → 3.60 (-32%) | 3,513 → 3,544 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
