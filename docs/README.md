# Relations

Every relationship usage of the [Laravel documentation](https://laravel.com/docs/eloquent-relationships), on the school domain of the [reference guide](https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu). Each page shows the models, the SQL with and without the package, why each join type was chosen, and a benchmark. Every usage is a test that compares the package's models with stock Eloquent's, on SQLite, MySQL and PostgreSQL.

![Wall time with the package as a share of stock Eloquent, 100 parent rows](benchmarks/charts/overview.svg)

| # | Usage | Joins | Queries | Wall time, 100 parents (SQLite / MySQL / PostgreSQL) |
|---|---|---|---|---|
| 01 | [Has One](relations/01-has-one.md) | `profile` LEFT | 2 → 1 | +1% / -6% / +4% |
| 02 | [Belongs To (nullable foreign key)](relations/02-belongs-to-nullable.md) | `student` LEFT | 2 → 1 | +2% / -4% / +5% |
| 03 | [Has One with a default model](relations/03-has-one-with-default.md) | `profileOrDefault` LEFT | 2 → 1 | -1% / -3% / +3% |
| 04 | [Has Many](relations/04-has-many.md) | `students` LEFT | 2 → 1 | +6% / +3% / +11% |
| 05 | [Has Many with chaperone()](relations/05-has-many-chaperone.md) | `studentsWithClassroom` LEFT | 2 → 1 | +7% / +8% / +11% |
| 06 | [Belongs To (required foreign key)](relations/06-belongs-to-required.md) | `student` INNER | 2 → 1 | +5% / +4% / +12% |
| 07 | [Has One of Many: latestOfMany() and oldestOfMany()](relations/07-latest-and-oldest-of-many.md) | `latestExam` LEFT, `firstExam` LEFT | 3 → 1 | -2% / -5% / +2% |
| 08 | [Has One of Many: ofMany()](relations/08-of-many.md) | `bestExam` LEFT | 2 → 1 | +3% / -10% / +7% |
| 09 | [Converting a Has Many to Has One with one()](relations/09-many-to-one.md) | `latestExamViaOne` LEFT | 2 → 1 | +3% / -8% / +4% |
| 10 | [Has One Through](relations/10-has-one-through.md) | `principalOffice` LEFT | 2 → 1 | +1% / -2% / -9% |
| 11 | [Has Many Through](relations/11-has-many-through.md) | `students` LEFT | 2 → 1 | +14% / +16% / +8% |
| 12 | [Has Many Through with through()->has()](relations/12-through-has.md) | `studentsViaThrough` LEFT | 2 → 1 | +17% / +13% / +6% |
| 13 | [Scoped relationship (withAttributes)](relations/13-scoped-relation.md) | `pinnedAnnouncements` LEFT | 2 → 1 | +6% / -4% / -2% |
| 14 | [Many to Many](relations/14-belongs-to-many.md) | `courses` LEFT | 2 → 1 | +6% / +3% / +12% |
| 15 | [Many to Many with pivot columns, timestamps and a custom accessor](relations/15-pivot-columns.md) | `enrollments` LEFT | 2 → 1 | +3% / +3% / +12% |
| 16 | [Many to Many with a custom pivot model](relations/16-custom-pivot-model.md) | `enrollmentsWithModel` LEFT | 2 → 1 | +6% / +3% / +13% |
| 17 | [Filtering and ordering by pivot columns](relations/17-pivot-filter-and-order.md) | `gradedCourses` LEFT | 2 → 1 | +4% / +0% / +9% |
| 18 | [One to One (Polymorphic)](relations/18-morph-one.md) | `photo` LEFT | 2 → 1 | -2% / -5% / -6% |
| 19 | [One of Many (Polymorphic)](relations/19-morph-one-of-many.md) | `latestAnnouncement` LEFT | 2 → 1 | +7% / -10% / +3% |
| 20 | [One to Many (Polymorphic)](relations/20-morph-many.md) | `announcements` LEFT | 2 → 1 | +5% / -8% / +2% |
| 21 | [Morph To with known types](relations/21-morph-to.md) | `author` LEFT | 2 → 1 | +17% / +17% / +20% |
| 22 | [Morph To with morphWith()](relations/22-morph-to-morph-with.md) | `author` LEFT | 3 → 2 | +12% / +12% / +14% |
| 23 | [Many to Many (Polymorphic)](relations/23-morph-to-many.md) | `events` LEFT | 2 → 1 | +10% / -2% / +7% |
| 24 | [Many to Many (Polymorphic), inverse](relations/24-morphed-by-many.md) | `students` LEFT | 3 → 2 | +9% / +3% / +4% |
| 25 | [Dynamic relationship (resolveRelationUsing)](relations/25-dynamic-relation.md) | `homeroom` LEFT | 2 → 1 | +6% / +1% / +9% |
| 26 | [Self relation, nested twice](relations/26-self-relation.md) | `prerequisite` LEFT, `prerequisite.prerequisite` LEFT | 2 → 1 | +13% / +11% / +11% |
| 27 | [Related models with soft deletes](relations/27-soft-deletes.md) | `courses` LEFT | 2 → 1 | +7% / +1% / +7% |
| 28 | [Eager loading specific columns](relations/28-specific-columns.md) | `students` LEFT | 2 → 1 | +5% / +7% / +12% |
| 29 | [Constraining eager loads (where, order, limit per parent)](relations/29-constrained-eager-load.md) | `students` LEFT | 2 → 1 | +9% / +6% / +20% |
| 30 | [Nested eager loading](relations/30-nested.md) | `classrooms` LEFT, `classrooms.students` LEFT, `classrooms.students.courses` LEFT | 4 → 1 | +17% / -7% / +4% |
| 31 | [withWhereHas()](relations/31-with-where-has.md) | `students` INNER | 2 → 1 | +7% / +0% / +2% |
| 32 | [Eager loading by default ($with)](relations/32-default-eager-load.md) | `student` INNER | 2 → 1 | +1% / -3% / +11% |
| 33 | [Lazy eager loading (load) is left to Eloquent](relations/33-lazy-eager-load.md) | — | 2 → 2 | +0% / +2% / +0% |
| 34 | [paginate() with a to-many relation](relations/34-paginate.md) | `students` LEFT | 3 → 2 | +26% / +9% / +13% |
| 35 | [first() with a to-one relation](relations/35-first.md) | `student` INNER | 2 → 1 | +40% / -5% / +19% |
| 36 | [Limit and unqualified columns on the parent](relations/36-limit-and-ambiguous-columns.md) | `exams` LEFT | 2 → 1 | +30% / +11% / +19% |
| 37 | [Required, then optional relations in a chain](relations/37-inner-then-left.md) | `student` INNER, `student.classroom` LEFT, `student.classroom.school` LEFT | 4 → 1 | +6% / -3% / +17% |
| 38 | [withCount() inside an eager load](relations/38-related-with-count.md) | `courses` LEFT | 2 → 1 | +5% / +3% / +2% |

Wall time: change of the median with the package (negative is faster). Measured on aarch64 (4 cores), PHP 8.4.28, Laravel 13.48.0, 2026-12-17; databases on the same machine, so there is no network round trip to save: see [Benchmarks](benchmarks/README.md).
