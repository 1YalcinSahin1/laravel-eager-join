# 13. Scoped relationship (withAttributes)

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `13`)

```php
Teacher::with('pinnedAnnouncements')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `pinnedAnnouncements` | LEFT JOIN |

## Models

`Teacher::pinnedAnnouncements`

```php
public function pinnedAnnouncements(): MorphMany
{
    return $this->morphMany(Announcement::class, 'author')->withAttributes(['pinned' => true]);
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
where "announcements"."pinned" = 1 and "announcements"."author_id" in (1, 2, 3, 4) and "announcements"."author_type" = 'teacher';
```

With the package, 1 query:

```sql
select "teachers".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7"
from "teachers"
left join (select "announcements"."id" as "__ej1_0", "announcements"."title" as "__ej1_1", "announcements"."body" as "__ej1_2", "announcements"."pinned" as "__ej1_3", "announcements"."author_type" as "__ej1_4", "announcements"."author_id" as "__ej1_5", "announcements"."created_at" as "__ej1_6", "announcements"."updated_at" as "__ej1_7"
from "announcements"
where "announcements"."pinned" = 1 and "announcements"."author_type" = 'teacher') as "ej1" on "ej1"."__ej1_5" = "teachers"."id"
order by "teachers"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/13-scoped-relation.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.12 → 1.33 (+19%) | 1.13 → 1.35 (+19%) | in PHP CPU | 45 → 58 (+28%) |
| SQLite | 100 | 2 → 1 | 4.93 → 5.25 (+6%) | 4.94 → 5.22 (+6%) | in PHP CPU | 312 → 333 (+6%) |
| SQLite | 1000 | 2 → 1 | 45.74 → 43.08 (-6%) | 48.30 → 45.52 (-6%) | in PHP CPU | 2,969 → 3,012 (+1%) |
| MySQL | 10 | 2 → 1 | 1.85 → 1.86 (+0%) | 1.41 → 1.51 (+8%) | 0.50 → 0.50 (+0%) | 74 → 83 (+12%) |
| MySQL | 100 | 2 → 1 | 6.59 → 6.29 (-4%) | 5.26 → 5.48 (+4%) | 1.50 → 1.20 (-20%) | 312 → 333 (+7%) |
| MySQL | 1000 | 2 → 1 | 49.03 → 48.16 (-2%) | 45.49 → 41.91 (-8%) | 4.20 → 6.90 (+64%) | 2,968 → 3,011 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 1.82 → 2.08 (+14%) | 1.57 → 1.49 (-5%) | 0.50 → 0.60 (+20%) | 45 → 60 (+33%) |
| PostgreSQL | 100 | 2 → 1 | 6.29 → 6.17 (-2%) | 5.47 → 5.83 (+7%) | 1.00 → 1.10 (+10%) | 312 → 333 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 50.82 → 43.60 (-14%) | 46.79 → 41.73 (-11%) | 5.50 → 2.20 (-60%) | 2,969 → 3,012 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
