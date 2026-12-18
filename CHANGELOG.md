# Changelog

## 1.0.0 - 2026-12-18

First release.

- Eager loads run as one SQL query with a join per relation: every relationship type in the Laravel documentation,
  nested and constrained eager loads, pivots, morphs, one-of-many, through relations, `withWhereHas`, pagination.
- Results identical to stock Eloquent, tested against it on SQLite, MySQL and PostgreSQL with Laravel 12 and 13.
- Global or per-model activation; per-query and per-model join types (`inner`, `left`) and opt-outs.
- `connections`, `strict` mode, the `RelationNotJoined` event and fallback logging.
- `eager-join:doctor`, `eager-join:explain` and `eager-join:cache` commands.
- Benchmarks on three databases, on the same machine and over a simulated network.
