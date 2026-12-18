# 21. Morph To with known types

[← All relations](../README.md) · Reference: [Polymorphic One to Many](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `21`)

```php
Announcement::with('author')->get();
```

The possible types come from the `morph_to.types` config: one LEFT JOIN per type, each matching on the morph type too.

## Joins

| Relation | Loaded with |
|---|---|
| `author` | LEFT JOIN |

## Models

`Announcement::author`

```php
public function author(): MorphTo
{
    return $this->morphTo();
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Announcement`](../../tests/Fixtures/School/Models/Announcement.php), [`Teacher`](../../tests/Fixtures/School/Models/Teacher.php), [`Principal`](../../tests/Fixtures/School/Models/Principal.php)

## SQL

Stock Eloquent, 3 queries:

```sql
select *
from "announcements";

select *
from "teachers"
where "teachers"."id" in (1, 2, 4);

select *
from "principals"
where "principals"."id" in (1, 2, 3);
```

With the package, 1 query:

```sql
select "announcements".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej2"."__ej2_0", "ej2"."__ej2_1", "ej2"."__ej2_2", "ej2"."__ej2_3", "ej2"."__ej2_4"
from "announcements"
left join (select "teachers"."id" as "__ej1_0", "teachers"."name" as "__ej1_1", "teachers"."created_at" as "__ej1_2", "teachers"."updated_at" as "__ej1_3"
from "teachers") as "ej1" on "ej1"."__ej1_0" = "announcements"."author_id" and "announcements"."author_type" = 'teacher'
left join (select "principals"."id" as "__ej2_0", "principals"."school_id" as "__ej2_1", "principals"."name" as "__ej2_2", "principals"."created_at" as "__ej2_3", "principals"."updated_at" as "__ej2_4"
from "principals") as "ej2" on "ej2"."__ej2_0" = "announcements"."author_id" and "announcements"."author_type" = 'principal'
order by "announcements"."id" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/21-morph-to.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.11 → 1.59 (+44%) | 1.12 → 1.61 (+43%) | in PHP CPU | 48 → 71 (+47%) |
| SQLite | 100 | 2 → 1 | 4.98 → 5.82 (+17%) | 4.96 → 5.80 (+17%) | in PHP CPU | 323 → 351 (+9%) |
| SQLite | 1000 | 2 → 1 | 45.65 → 49.35 (+8%) | 45.19 → 48.30 (+7%) | in PHP CPU | 3,048 → 3,084 (+1%) |
| MySQL | 10 | 2 → 1 | 1.85 → 2.24 (+21%) | 1.43 → 1.86 (+30%) | 0.60 → 0.40 (-33%) | 79 → 94 (+18%) |
| MySQL | 100 | 2 → 1 | 6.12 → 7.17 (+17%) | 5.40 → 7.11 (+32%) | 0.90 → 1.20 (+33%) | 323 → 351 (+9%) |
| MySQL | 1000 | 2 → 1 | 48.50 → 52.63 (+9%) | 45.92 → 48.46 (+6%) | 3.40 → 4.30 (+26%) | 3,047 → 3,084 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 1.75 → 2.44 (+40%) | 1.35 → 1.82 (+35%) | 0.40 → 0.70 (+75%) | 48 → 71 (+47%) |
| PostgreSQL | 100 | 2 → 1 | 5.71 → 6.84 (+20%) | 5.08 → 5.91 (+16%) | 0.80 → 1.10 (+38%) | 323 → 351 (+9%) |
| PostgreSQL | 1000 | 2 → 1 | 47.01 → 49.05 (+4%) | 44.09 → 46.82 (+6%) | 3.40 → 2.90 (-15%) | 3,048 → 3,084 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
