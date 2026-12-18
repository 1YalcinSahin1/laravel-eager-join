# 10. Has One Through

[← All relations](../README.md) · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `10`)

```php
School::with('principalOffice')->get();
```

## Joins

| Relation | Loaded with |
|---|---|
| `principalOffice` | LEFT JOIN |

## Models

`School::principalOffice`

```php
public function principalOffice(): HasOneThrough
{
    return $this->hasOneThrough(Office::class, Principal::class);
}
```

Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: [`School`](../../tests/Fixtures/School/Models/School.php), [`Principal`](../../tests/Fixtures/School/Models/Principal.php), [`Office`](../../tests/Fixtures/School/Models/Office.php)

## SQL

Stock Eloquent, 2 queries:

```sql
select *
from "schools";

select "offices".*, "principals"."school_id" as "laravel_through_key"
from "offices"
inner join "principals" on "principals"."id" = "offices"."principal_id"
where "principals"."school_id" in (1, 2, 3);
```

With the package, 1 query:

```sql
select "schools".*, "ej1"."__ej1_0", "ej1"."__ej1_1", "ej1"."__ej1_2", "ej1"."__ej1_3", "ej1"."__ej1_4", "ej1"."__ej1_5"
from "schools"
left join (select "offices"."id" as "__ej1_0", "offices"."principal_id" as "__ej1_1", "offices"."room" as "__ej1_2", "offices"."created_at" as "__ej1_3", "offices"."updated_at" as "__ej1_4", "principals"."school_id" as "__ej1_5"
from "offices"
inner join "principals" on "principals"."id" = "offices"."principal_id") as "ej1" on "ej1"."__ej1_5" = "schools"."id"
order by "schools"."id" asc, "ej1"."__ej1_0" asc;
```

SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.

## Benchmark

![Stock Eloquent and the package for 100 parent rows](../benchmarks/charts/10-has-one-through.svg)

| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |
|---|---:|---|---|---|---|---|
| SQLite | 10 | 2 → 1 | 1.08 → 1.34 (+24%) | 1.10 → 1.34 (+22%) | in PHP CPU | 38 → 51 (+33%) |
| SQLite | 100 | 2 → 1 | 4.11 → 4.15 (+1%) | 4.11 → 4.18 (+2%) | in PHP CPU | 226 → 240 (+6%) |
| SQLite | 1000 | 2 → 1 | 35.94 → 32.74 (-9%) | 36.54 → 34.55 (-5%) | in PHP CPU | 2,097 → 2,110 (+1%) |
| MySQL | 10 | 2 → 1 | 1.76 → 1.93 (+10%) | 1.35 → 1.48 (+10%) | 0.60 → 0.50 (-17%) | 71 → 82 (+15%) |
| MySQL | 100 | 2 → 1 | 5.43 → 5.35 (-2%) | 4.41 → 4.37 (-1%) | 1.10 → 1.00 (-9%) | 233 → 240 (+3%) |
| MySQL | 1000 | 2 → 1 | 38.63 → 37.99 (-2%) | 35.92 → 34.12 (-5%) | 3.20 → 5.90 (+84%) | 2,097 → 2,110 (+1%) |
| PostgreSQL | 10 | 2 → 1 | 1.78 → 2.64 (+48%) | 1.31 → 1.96 (+50%) | 0.60 → 1.00 (+67%) | 38 → 51 (+33%) |
| PostgreSQL | 100 | 2 → 1 | 5.84 → 5.34 (-9%) | 4.79 → 4.72 (-2%) | 1.50 → 1.20 (-20%) | 226 → 240 (+6%) |
| PostgreSQL | 1000 | 2 → 1 | 41.19 → 34.10 (-17%) | 37.47 → 31.84 (-15%) | 4.00 → 2.30 (-43%) | 2,097 → 2,110 (+1%) |

Each cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of 100 runs. [How it is measured](../benchmarks/README.md).
