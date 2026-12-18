<?php

namespace Sineld\EagerJoin\Tests\Fixtures\School;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The school schema of the reference guide, plus the tables needed for the remaining relation types.
 *
 * @see https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu
 */
final class SchoolSchema
{
    public static function create(?string $connection = null): void
    {
        $schema = Schema::connection($connection);
        $schema->dropAllTables();

        $schema->create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $schema->create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('name');
            $table->integer('capacity');
            $table->timestamps();
        });

        $schema->create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('classroom_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('mentor_id')->nullable()->index()->constrained('students')->nullOnDelete();
            $table->timestamps();
        });

        $schema->create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('bio')->nullable();
            $table->string('avatar')->nullable();
            $table->foreignId('student_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        $schema->create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->index()->constrained()->cascadeOnDelete();
            $table->integer('score');
            $table->dateTime('taken_at');
            $table->timestamps();
        });

        $schema->create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $schema->create('principals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        $schema->create('offices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->index()->constrained()->cascadeOnDelete();
            $table->string('room');
            $table->timestamps();
        });

        $schema->create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->boolean('pinned')->default(false);
            $table->nullableMorphs('author');
            $table->timestamps();
        });

        $schema->create('photos', function (Blueprint $table) {
            $table->id();
            $table->morphs('imageable');
            $table->string('path');
            $table->timestamps();
        });

        $schema->create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('prerequisite_id')->nullable()->index()->constrained('courses')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('course_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->index()->constrained()->cascadeOnDelete();
            $table->decimal('grade', 4, 2)->nullable();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();
        });

        $schema->create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('date');
            $table->timestamps();
        });

        $schema->create('attendees', function (Blueprint $table) {
            $table->id();
            $table->morphs('participant');
            $table->foreignId('event_id')->index()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }
}
