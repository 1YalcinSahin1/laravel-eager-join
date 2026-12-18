# 19. One of Many (Polymorphic)

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `19`)

```php
Teacher::with('latestAnnouncement')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `latestAnnouncement` | LEFT JOIN |

## Models

`Teacher::latestAnnouncement`

```php
public function latestAnnouncement(): MorphOne
{
    return $this->morphOne(Announcement::class, 'author')->latestOfMany();
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Teacher`](../../tests/Fixtures/School/Models/Teacher.php), [`Announcement`](../../tests/Fixtures/School/Models/Announcement.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "teachers";

select "announcements".*
from "announcements"
inner join (select MAX("announcements"."id") as "id_aggregate", "announcements"."author_id", "announcements"."author_type"
from "announcements"
where "announcements"."author_id" in (1, 2, 3, 4) and "announcements"."author_type" = 'teacher' group by "announcements"."author_id", "announcements"."author_type") as "latestOfMany" on "latestOfMany"."id_aggregate" = "announcements"."id" and "latestOfMany"."author_type" = "announcements"."author_type" and "latestOfMany"."author_id" = "announcements"."author_id";
```

With the package, 1 query:

```sql
select "teachers".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5", "ej1"."__ej1_6", "ej1"."__ej1_7"
from "teachers"
left join (select "announcements"."id" as "__ej1_0", "announcements"."title" as "__ej1_1", "announcements"."body" as "__ej1_2", "announcements"."pinned" as "__ej1_3", "announcements"."author_type" as "__ej1_4", "announcements"."author_id" as "__ej1_5", "announcements"."created_at" as "__ej1_6", "announcements"."updated_at" as "__ej1_7"
from "announcements"
inner join (select MAX("announcements"."id") as "id_aggregate", "announcements"."author_id", "announcements"."author_type"
from "announcements"
where "announcements"."author_type" = 'teacher' group by "announcements"."author_id", "announcements"."author_type") as "latestOfMany" on "latestOfMany"."id_aggregate" = "announcements"."id" and "latestOfMany"."author_type" = "announcements"."author_type" and "latestOfMany"."author_id" = "announcements"."author_id") as "ej1" on "ej1"."__ej1_5" = "teachers"."id"
order by "teachers"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/19-morph-one-of-many.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.32 → 1.60 (+21%) | 1.33 → 1.61 (+20%) | in PHP CPU | 50 → 65 (+29%) |
| SQLite | 100 | 2 → 1 | 4.99 → 5.33 (+7%) | 5.05 → 5.33 (+5%) | in PHP CPU | 309 → 331 (+7%) |
| SQLite | 1000 | 2 → 1 | 45.05 → 42.26 (-6%) | 44.91 → 42.24 (-6%) | in PHP CPU | 2,888 → 2,926 (+1%) |
| MySQL | 10 | 2 → 1 | 2.22 → 2.16 (-3%) | 1.58 → 1.69 (+7%) | 0.70 → 0.60 (-14%) | 79 → 91 (+15%) |
| MySQL | 100 | 2 → 1 | 7.08 → 6.40 (-10%) | 5.79 → 5.35 (-8%) | 1.70 → 1.20 (-29%) | 309 → 331 (+7%) |
| MySQL | 1000 | 2 → 1 | 53.18 → 47.68 (-10%) | 47.29 → 43.16 (-9%) | 7.80 → 5.60 (-28%) | 2,888 → 2,926 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 2.55 → 3.20 (+25%) | 1.93 → 1.93 (+0%) | 1.10 → 1.40 (+27%) | 50 → 65 (+29%) |
| PostgreSQL | 100 | 2 → 1 | 7.28 → 7.47 (+3%) | 5.55 → 5.72 (+3%) | 1.70 → 2.10 (+24%) | 309 → 331 (+7%) |
| PostgreSQL | 1000 | 2 → 1 | 50.15 → 44.10 (-12%) | 45.94 → 41.86 (-9%) | 6.30 → 3.70 (-41%) | 2,888 → 2,926 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
