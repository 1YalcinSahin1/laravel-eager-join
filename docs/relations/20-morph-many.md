# 20. One to Many (Polymorphic)

[← All relations](../README.md) · Reference: [Polymorphic One to Many](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `20`)

```php
Teacher::with('announcements')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `announcements` | LEFT JOIN |

## Models

`Teacher::announcements`

```php
public function announcements(): MorphMany
{
    return $this->morphMany(Announcement::class, 'author');
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Teacher`](../../tests/Fixtures/School/Models/Teacher.php), [`Announcement`](../../tests/Fixtures/School/Models/Announcement.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "teachers";

select *
from "announcements"
where "announcements"."author_id" in (1, 2, 3, 4) and "announcements"."author_type" = 'teacher';
```

With the package, 1 query:

```sql
select "teachers".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7"
from "teachers"
left join (select "announcements"."id" as "__ej1_0", "announcements"."title" as "__ej1_1", "announcements"."body" as "__ej1_2", "announcements"."pinned" as "__ej1_3", "announcements"."author_type" as "__ej1_4", "announcements"."author_id" as "__ej1_5", "announcements"."created_at" as "__ej1_6", "announcements"."updated_at" as "__ej1_7"
from "announcements"
where "announcements"."author_type" = 'teacher') as "ej1" on "ej1"."__ej1_5" = "teachers"."id"
order by "teachers"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/20-morph-many.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.17 → 1.36 (+16%) | 1.18 → 1.37 (+16%) | in PHP CPU | 50 → 63 (+25%) |
| SQLite | 100 | 2 → 1 | 5.55 → 5.82 (+5%) | 5.59 → 5.83 (+4%) | in PHP CPU | 365 → 386 (+6%) |
| SQLite | 1000 | 2 → 1 | 53.31 → 50.38 (-5%) | 53.39 → 50.34 (-6%) | in PHP CPU | 3,504 → 3,557 (+2%) |
| MySQL | 10 | 2 → 1 | 1.99 → 2.09 (+5%) | 1.49 → 1.80 (+21%) | 0.60 → 0.60 (+0%) | 76 → 85 (+11%) |
| MySQL | 100 | 2 → 1 | 8.08 → 7.42 (-8%) | 6.54 → 6.30 (-4%) | 1.80 → 1.30 (-28%) | 365 → 386 (+6%) |
| MySQL | 1000 | 2 → 1 | 57.92 → 59.72 (+3%) | 55.03 → 53.21 (-3%) | 4.40 → 7.90 (+80%) | 3,504 → 3,557 (+2%) |
| PostgreSQL | 10 | 2 → 1 | 1.94 → 2.40 (+24%) | 1.43 → 1.68 (+17%) | 0.40 → 0.80 (+100%) | 50 → 65 (+29%) |
| PostgreSQL | 100 | 2 → 1 | 6.83 → 6.99 (+2%) | 5.92 → 6.21 (+5%) | 1.00 → 1.20 (+20%) | 365 → 386 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 59.33 → 52.23 (-12%) | 57.10 → 50.59 (-11%) | 5.90 → 2.80 (-53%) | 3,504 → 3,557 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
