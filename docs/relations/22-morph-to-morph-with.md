# 22. Morph To with morphWith()

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `22`)

```php
Announcement::with(['author' => fn (MorphTo $morphTo) => $morphTo->morphWith([Teacher::class => ['photo'], Principal::class => []])])->get();
```

The types named in `morphWith()` are joined. The nested `photo` of teachers is loaded per type by Eloquent, as stock Eloquent does.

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

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`Announcement`](../../tests/Fixtures/School/Models/Announcement.php), [`Teacher`](../../tests/Fixtures/School/Models/Teacher.php), [`Principal`](../../tests/Fixtures/School/Models/Principal.php), [`Photo`](../../tests/Fixtures/School/Models/Photo.php)

## SQL

Stock Eloquent, 4 queries:

```sql
select *
from "announcements";

select *
from "teachers"
where "teachers"."id" in (1, 2, 4);

select *
from "photos"
where "photos"."imageable_id" in (1, 2, 4) and "photos"."imageable_type" = 'teacher';

select *
from "principals"
where "principals"."id" in (1, 2, 3);
```

With the package, 2 queries:

```sql
select "announcements".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej2"."__ej2_0", "ej2"."__ej2_1", "ej2"."__ej2_2", "ej2"."__ej2_3", "ej2"."__ej2_4"
from "announcements"
left join (select "teachers"."id" as "__ej1_0", "teachers"."name" as "__ej1_1", "teachers"."created_at" as "__ej1_2", "teachers"."updated_at" as "__ej1_3"
from "teachers") as "ej1" on "ej1"."__ej1_0" = "announcements"."author_id" and "announcements"."author_type" = 'teacher'
left join (select "principals"."id" as "__ej2_0", "principals"."school_id" as "__ej2_1", "principals"."name" as "__ej2_2", "principals"."created_at" as "__ej2_3", "principals"."updated_at" as "__ej2_4"
from "principals") as "ej2" on "ej2"."__ej2_0" = "announcements"."author_id" and "announcements"."author_type" = 'principal'
order by "announcements"."id" asc;

select *
from "photos"
where "photos"."imageable_id" in (1, 2, 4) and "photos"."imageable_type" = 'teacher';
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/22-morph-to-morph-with.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 3 → 2 | 1.66 → 2.19 (+32%) | 1.66 → 2.19 (+32%) | in PHP CPU | 65 → 88 (+35%) |
| SQLite | 100 | 3 → 2 | 6.79 → 7.58 (+12%) | 6.86 → 7.61 (+11%) | in PHP CPU | 407 → 437 (+7%) |
| SQLite | 1000 | 3 → 2 | 59.89 → 62.89 (+5%) | 64.82 → 63.89 (-1%) | in PHP CPU | 3,807 → 3,870 (+2%) |
| MySQL | 10 | 3 → 2 | 2.77 → 3.10 (+12%) | 2.08 → 2.55 (+22%) | 0.90 → 0.90 (+0%) | 98 → 121 (+24%) |
| MySQL | 100 | 3 → 2 | 8.79 → 9.89 (+12%) | 7.13 → 8.09 (+13%) | 1.70 → 1.70 (+0%) | 415 → 445 (+7%) |
| MySQL | 1000 | 3 → 2 | 66.02 → 70.03 (+6%) | 61.81 → 65.74 (+6%) | 5.80 → 7.10 (+22%) | 3,807 → 3,870 (+2%) |
| PostgreSQL | 10 | 3 → 2 | 2.62 → 3.41 (+30%) | 1.94 → 2.48 (+27%) | 0.70 → 0.90 (+29%) | 65 → 88 (+35%) |
| PostgreSQL | 100 | 3 → 2 | 8.05 → 9.17 (+14%) | 6.92 → 7.73 (+12%) | 1.00 → 1.50 (+50%) | 407 → 437 (+7%) |
| PostgreSQL | 1000 | 3 → 2 | 64.33 → 66.18 (+3%) | 58.85 → 61.40 (+4%) | 5.90 → 5.40 (-8%) | 3,807 → 3,870 (+2%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
