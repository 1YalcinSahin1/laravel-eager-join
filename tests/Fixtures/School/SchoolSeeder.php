<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School;

use Illuminate\Support\Facades\DB;

/**
 * Deterministic school data. Every relation has parents with none, one and many related rows.
 * Scale 1 is the test data set; larger scales are used by the benchmarks.
 */
final class SchoolSeeder
{
    private const STAMP = '2026-01-01 08:00:00';

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $rows = [];

    public static function run(int $scale = 1, ?string $connection = null): void
    {
        (new self)->build($scale)->insert($connection);
    }

    private function build(int $scale): self
    {
        $schools = 3 * $scale;
        $teachers = 4 * $scale;
        $courses = 6 * $scale;
        $events = 3 * $scale;

        for ($id = 1; $id <= $schools; $id++) {
            $this->add('schools', ['id' => $id, 'name' => "School {$id}"]);
        }

        $classroom = 0;
        $principal = 0;

        for ($school = 1; $school <= $schools; $school++) {
            if ($school % 3 === 0) {
                continue; // a school without classrooms and principal
            }

            $this->add('principals', ['id' => ++$principal, 'school_id' => $school, 'name' => "Principal {$principal}"]);

            for ($i = 0; $i < 3; $i++) {
                $classroom++;
                $this->add('classrooms', ['id' => $classroom, 'school_id' => $school, 'name' => "Classroom {$classroom}", 'capacity' => 20 + $classroom % 10]);
            }
        }

        $this->add('principals', ['id' => ++$principal, 'school_id' => null, 'name' => "Principal {$principal}"]);
        $this->add('classrooms', ['id' => ++$classroom, 'school_id' => null, 'name' => "Classroom {$classroom}", 'capacity' => 25]);

        for ($id = 1; $id <= $principal; $id += 2) {
            $this->add('offices', ['id' => intdiv($id, 2) + 1, 'principal_id' => $id, 'room' => "Room {$id}"]);
        }

        $student = 0;

        for ($room = 1; $room <= $classroom; $room++) {
            for ($i = 0; $i < [0, 4, 8][$room % 3]; $i++) {
                $this->student(++$student, $room);
            }
        }

        $this->student(++$student, null);
        $this->student(++$student, null);

        $this->add('profiles', ['id' => count($this->rows['profiles']) + 1, 'student_id' => null, 'bio' => 'Orphan profile', 'avatar' => null]);

        for ($id = 1; $id <= $teachers; $id++) {
            $this->add('teachers', ['id' => $id, 'name' => "Teacher {$id}"]);

            for ($k = 0; $k < $id % 3; $k++) {
                $this->announcement('teacher', $id, $k === 0);
            }

            if ($id % 2 === 0) {
                $this->photo('teacher', $id);
            }
        }

        for ($id = 1; $id <= $principal; $id++) {
            $this->announcement('principal', $id, false);
            $this->photo('principal', $id);
        }

        $this->announcement(null, null, false);

        for ($id = 1; $id <= $courses; $id++) {
            $this->add('courses', [
                'id' => $id,
                'title' => "Course {$id}",
                'description' => $id % 2 ? "About course {$id}" : null,
                'prerequisite_id' => $id > 1 && $id % 2 === 0 ? $id - 1 : null,
                'deleted_at' => $id % 6 === 0 ? self::STAMP : null,
            ]);
        }

        for ($id = 1; $id <= $student; $id++) {
            for ($k = 0; $k < $id % 3 + 1; $k++) {
                $this->add('course_student', [
                    'id' => count($this->rows['course_student'] ?? []) + 1,
                    'course_id' => ($id + $k * 2) % $courses + 1,
                    'student_id' => $id,
                    'grade' => ($id + $k) % 4 === 0 ? null : 50 + ($id * 7 + $k * 3) % 50 + 0.5,
                    'enrolled_at' => date('Y-m-d H:i:s', strtotime(self::STAMP) + ($id * 3 + $k) * 60),
                ]);
            }
        }

        for ($id = 1; $id <= $events; $id++) {
            $this->add('events', ['id' => $id, 'title' => "Event {$id}", 'date' => date('Y-m-d', strtotime(self::STAMP) + $id * 86400)]);
        }

        for ($id = 2; $id <= $student; $id += 2) {
            $this->attend('student', $id, $id % $events + 1);
        }

        for ($id = 1; $id <= $teachers; $id++) {
            $this->attend('teacher', $id, $id % $events + 1);
            $this->attend('teacher', $id, ($id + 1) % $events + 1);
        }

        return $this;
    }

    private function student(int $id, ?int $classroom): void
    {
        $this->add('students', [
            'id' => $id,
            'name' => "Student {$id}",
            'classroom_id' => $classroom,
            'mentor_id' => $id > 1 && $id % 3 === 0 ? $id - 1 : null,
        ]);

        if ($id % 3 !== 0) {
            $this->add('profiles', ['id' => count($this->rows['profiles'] ?? []) + 1, 'student_id' => $id, 'bio' => "Bio of student {$id}", 'avatar' => "avatars/{$id}.png"]);
        }

        for ($k = 0; $k < $id % 4; $k++) {
            $this->add('exams', [
                'id' => count($this->rows['exams'] ?? []) + 1,
                'student_id' => $id,
                'score' => ($id * 7 + $k * 13) % 100,
                'taken_at' => date('Y-m-d H:i:s', strtotime(self::STAMP) + ($id + $k * 5) * 60),
            ]);
        }

        if ($id % 4 === 1) {
            $this->photo('student', $id);
        }
    }

    private function announcement(?string $type, ?int $id, bool $pinned): void
    {
        $number = count($this->rows['announcements'] ?? []) + 1;

        $this->add('announcements', [
            'id' => $number,
            'title' => "Announcement {$number}",
            'body' => "Body of announcement {$number}",
            'pinned' => $pinned,
            'author_type' => $type,
            'author_id' => $id,
        ]);
    }

    private function photo(string $type, int $id): void
    {
        $number = count($this->rows['photos'] ?? []) + 1;

        $this->add('photos', ['id' => $number, 'imageable_type' => $type, 'imageable_id' => $id, 'path' => "photos/{$type}-{$id}.jpg"]);
    }

    private function attend(string $type, int $id, int $event): void
    {
        $this->add('attendees', [
            'id' => count($this->rows['attendees'] ?? []) + 1,
            'participant_type' => $type,
            'participant_id' => $id,
            'event_id' => $event,
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function add(string $table, array $row): void
    {
        $this->rows[$table][] = $row + ['created_at' => self::STAMP, 'updated_at' => self::STAMP];
    }

    private function insert(?string $connection): void
    {
        $db = DB::connection($connection);
        $order = ['schools', 'classrooms', 'students', 'profiles', 'exams', 'teachers', 'principals', 'offices', 'announcements', 'photos', 'courses', 'course_student', 'events', 'attendees'];

        foreach ($order as $table) {
            foreach (array_chunk($this->rows[$table] ?? [], 500) as $chunk) {
                $db->table($table)->insert($chunk);
            }
        }

        if ($db->getDriverName() === 'pgsql') {
            foreach ($order as $table) {
                $db->statement("select setval(pg_get_serial_sequence('{$table}', 'id'), coalesce(max(id), 1)) from {$table}");
            }
        }
    }
}
