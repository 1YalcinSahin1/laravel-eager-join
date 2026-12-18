<?php

namespace Sineld\EagerJoin\Tests\Scenarios;

/**
 * Every documented Eloquent relationship usage, on the school domain of the reference guide.
 *
 * @see https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu
 */
final class Scenarios
{
    /**
     * @return array<string, Scenario>
     */
    public static function all(): array
    {
        $scenarios = [
            new Scenario('01', 'has-one', 'Has One', "Student::with('profile')->get()",
                joins: ['profile' => 'left'], models: ['Student', 'Profile'], blog: 'One to One',
                notes: 'A student may have no profile, so the profile is LEFT JOINed.'),
            new Scenario('02', 'belongs-to-nullable', 'Belongs To (nullable foreign key)', "Profile::with('student')->get()",
                joins: ['student' => 'left'], models: ['Profile', 'Student'], blog: 'One to One',
                notes: '`profiles.student_id` is nullable, so a profile may have no student: LEFT JOIN.'),
            new Scenario('03', 'has-one-with-default', 'Has One with a default model', "Student::with('profileOrDefault')->get()",
                joins: ['profileOrDefault' => 'left'], models: ['Student', 'Profile'],
                notes: 'Students without a profile get the `withDefault()` model, exactly as with stock Eloquent.'),
            new Scenario('04', 'has-many', 'Has Many', "Classroom::with('students')->get()",
                joins: ['students' => 'left'], models: ['Classroom', 'Student'], blog: 'One to Many'),
            new Scenario('05', 'has-many-chaperone', 'Has Many with chaperone()', "Classroom::with('studentsWithClassroom')->get()",
                joins: ['studentsWithClassroom' => 'left'], models: ['Classroom', 'Student'],
                notes: 'Each student gets its classroom set without another query, through Eloquent\'s own `match()`.'),
            new Scenario('06', 'belongs-to-required', 'Belongs To (required foreign key)', "Exam::with('student')->get()",
                joins: ['student' => 'inner'], models: ['Exam', 'Student'],
                notes: '`exams.student_id` is NOT NULL and has a foreign key constraint, so every exam has a student: INNER JOIN.'),
            new Scenario('07', 'latest-and-oldest-of-many', 'Has One of Many: latestOfMany() and oldestOfMany()', "Student::with('latestExam', 'firstExam')->get()",
                joins: ['latestExam' => 'left', 'firstExam' => 'left'], models: ['Student', 'Exam']),
            new Scenario('08', 'of-many', 'Has One of Many: ofMany()', "Student::with('bestExam')->get()",
                joins: ['bestExam' => 'left'], models: ['Student', 'Exam']),
            new Scenario('09', 'many-to-one', 'Converting a Has Many to Has One with one()', "Student::with('latestExamViaOne')->get()",
                joins: ['latestExamViaOne' => 'left'], models: ['Student', 'Exam']),
            new Scenario('10', 'has-one-through', 'Has One Through', "School::with('principalOffice')->get()",
                joins: ['principalOffice' => 'left'], models: ['School', 'Principal', 'Office']),
            new Scenario('11', 'has-many-through', 'Has Many Through', "School::with('students')->get()",
                joins: ['students' => 'left'], models: ['School', 'Classroom', 'Student']),
            new Scenario('12', 'through-has', 'Has Many Through with through()->has()', "School::with('studentsViaThrough')->get()",
                joins: ['studentsViaThrough' => 'left'], models: ['School', 'Classroom', 'Student']),
            new Scenario('13', 'scoped-relation', 'Scoped relationship (withAttributes)', "Teacher::with('pinnedAnnouncements')->get()",
                joins: ['pinnedAnnouncements' => 'left'], models: ['Teacher', 'Announcement']),
            new Scenario('14', 'belongs-to-many', 'Many to Many', "Student::with('courses')->get()",
                joins: ['courses' => 'left'], models: ['Student', 'Course'], blog: 'Many to Many',
                notes: 'Soft deleted courses stay out, because the relation query keeps its global scopes.'),
            new Scenario('15', 'pivot-columns', 'Many to Many with pivot columns, timestamps and a custom accessor', "Student::with('enrollments')->get()",
                joins: ['enrollments' => 'left'], models: ['Student', 'Course'], blog: 'Bonus: pivot columns'),
            new Scenario('16', 'custom-pivot-model', 'Many to Many with a custom pivot model', "Student::with('enrollmentsWithModel')->get()",
                joins: ['enrollmentsWithModel' => 'left'], models: ['Student', 'Course', 'Enrollment']),
            new Scenario('17', 'pivot-filter-and-order', 'Filtering and ordering by pivot columns', "Student::with('gradedCourses')->get()",
                joins: ['gradedCourses' => 'left'], models: ['Student', 'Course'], ordered: true),
            new Scenario('18', 'morph-one', 'One to One (Polymorphic)', "Teacher::with('photo')->get()",
                joins: ['photo' => 'left'], models: ['Teacher', 'Photo']),
            new Scenario('19', 'morph-one-of-many', 'One of Many (Polymorphic)', "Teacher::with('latestAnnouncement')->get()",
                joins: ['latestAnnouncement' => 'left'], models: ['Teacher', 'Announcement']),
            new Scenario('20', 'morph-many', 'One to Many (Polymorphic)', "Teacher::with('announcements')->get()",
                joins: ['announcements' => 'left'], models: ['Teacher', 'Announcement'], blog: 'Polymorphic One to Many'),
            new Scenario('21', 'morph-to', 'Morph To with known types', "Announcement::with('author')->get()",
                joins: ['author' => 'left'], models: ['Announcement', 'Teacher', 'Principal'], blog: 'Polymorphic One to Many',
                notes: 'The possible types come from the `morph_to.types` config: one LEFT JOIN per type, each matching on the morph type too.'),
            new Scenario('22', 'morph-to-morph-with', 'Morph To with morphWith()', "Announcement::with(['author' => fn (MorphTo \$morphTo) => \$morphTo->morphWith([Teacher::class => ['photo'], Principal::class => []])])->get()",
                queries: 2, joins: ['author' => 'left'], models: ['Announcement', 'Teacher', 'Principal', 'Photo'],
                notes: 'The types named in `morphWith()` are joined. The nested `photo` of teachers is loaded per type by Eloquent, as stock Eloquent does.'),
            new Scenario('23', 'morph-to-many', 'Many to Many (Polymorphic)', "Student::with('events')->get()",
                joins: ['events' => 'left'], models: ['Student', 'Event'], blog: 'Polymorphic Many to Many'),
            new Scenario('24', 'morphed-by-many', 'Many to Many (Polymorphic), inverse', "Event::with('students', 'teachers')->get()",
                queries: 2, joins: ['students' => 'left'], fallbacks: ['teachers'], models: ['Event', 'Student', 'Teacher'], blog: 'Polymorphic Many to Many',
                notes: 'Two sibling to-many joins would multiply rows (students x teachers). With `to_many.max_per_query = 1` the second one loads with its own query.'),
            new Scenario('25', 'dynamic-relation', 'Dynamic relationship (resolveRelationUsing)', "Student::with('homeroom')->get()",
                joins: ['homeroom' => 'left'], models: ['Student', 'Classroom']),
            new Scenario('26', 'self-relation', 'Self relation, nested twice', "Course::with('prerequisite.prerequisite')->get()",
                joins: ['prerequisite' => 'left', 'prerequisite.prerequisite' => 'left'], models: ['Course'],
                notes: 'The same table is joined twice under different aliases.'),
            new Scenario('27', 'soft-deletes', 'Related models with soft deletes', "Student::with(['courses' => fn (\$query) => \$query->withTrashed()])->get()",
                joins: ['courses' => 'left'], models: ['Student', 'Course']),
            new Scenario('28', 'specific-columns', 'Eager loading specific columns', "Classroom::with('students:id,name,classroom_id')->get()",
                joins: ['students' => 'left'], models: ['Classroom', 'Student']),
            new Scenario('29', 'constrained-eager-load', 'Constraining eager loads (where, order, limit per parent)', "Classroom::with(['students' => fn (\$query) => \$query->where('name', 'like', 'Student 1%')->orderBy('name')->limit(2)])->get()",
                joins: ['students' => 'left'], models: ['Classroom', 'Student'], ordered: true,
                notes: 'The per-parent limit is Eloquent\'s own `ROW_NUMBER() OVER (PARTITION BY ...)` subquery, joined as a derived table.'),
            new Scenario('30', 'nested', 'Nested eager loading', "School::with('classrooms.students.courses')->get()",
                joins: ['classrooms' => 'left', 'classrooms.students' => 'left', 'classrooms.students.courses' => 'left'], models: ['School', 'Classroom', 'Student', 'Course']),
            new Scenario('31', 'with-where-has', 'withWhereHas()', "Classroom::withWhereHas('students', fn (\$query) => \$query->where('name', 'like', '%5%'))->get()",
                joins: ['students' => 'inner'], models: ['Classroom', 'Student'], blog: 'Bonus: querying relationship existence',
                notes: 'Only classrooms with a matching student are returned anyway, so the students are INNER JOINed.'),
            new Scenario('32', 'default-eager-load', 'Eager loading by default ($with)', 'ExamWithStudent::query()->get()',
                joins: ['student' => 'inner'], models: ['ExamWithStudent', 'Student']),
            new Scenario('33', 'lazy-eager-load', 'Lazy eager loading (load) is left to Eloquent', "Classroom::get()->load('students')",
                queries: 2, models: ['Classroom', 'Student'], blog: 'Bonus: lazy eager loading',
                notes: '`load()` runs after the parent query, so there is nothing to join: it stays a separate query.'),
            new Scenario('34', 'paginate', 'paginate() with a to-many relation', "Classroom::with('students')->paginate(3)",
                queries: 2, joins: ['students' => 'left'], models: ['Classroom', 'Student'],
                notes: 'The page is cut in a derived table before the join, so the LIMIT counts classrooms, not joined rows. The total still comes from its own count query.'),
            new Scenario('35', 'first', 'first() with a to-one relation', "Exam::with('student')->first()",
                joins: ['student' => 'inner'], models: ['Exam', 'Student']),
            new Scenario('36', 'limit-and-ambiguous-columns', 'Limit and unqualified columns on the parent', "Student::with('exams')->where('id', '>', 3)->latest('id')->limit(4)->get()",
                joins: ['exams' => 'left'], models: ['Student', 'Exam'], ordered: true,
                notes: '`id` exists in both tables. Related columns get unique aliases, so `where id` and `order by id` keep meaning the student.'),
            new Scenario('37', 'inner-then-left', 'Required, then optional relations in a chain', "Exam::with('student.classroom.school')->get()",
                joins: ['student' => 'inner', 'student.classroom' => 'left', 'student.classroom.school' => 'left'], models: ['Exam', 'Student', 'Classroom', 'School']),
            new Scenario('38', 'related-with-count', 'withCount() inside an eager load', "Student::with(['courses' => fn (\$query) => \$query->withCount('students')])->get()",
                joins: ['courses' => 'left'], models: ['Student', 'Course']),
        ];

        return array_combine(array_map(fn (Scenario $scenario) => $scenario->id, $scenarios), $scenarios);
    }
}
