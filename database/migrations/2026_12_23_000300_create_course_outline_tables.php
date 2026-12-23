<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The inside of a course (CRS-04 to CRS-06): ordered modules holding
 * ordered lessons. Both tables belong to one organization and point at
 * their course by composite foreign key (TEN-06). A second key ties a
 * lesson's module to the lesson's course, so the database refuses a lesson
 * sitting in a module of another course.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_modules', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_id', 'courses');
            // Rewritten on every reorder, so deliberately not unique.
            $table->unsignedSmallInteger('position');
            $table->string('title', 150);
            $table->text('summary')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            // What lessons point at, so module and course always agree.
            $table->unique(['course_id', 'id']);
            $table->index(['organization_id', 'course_id', 'position']);
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_id', 'courses');
            $table->foreignForOrganization('course_module_id', 'course_modules');
            $table->unsignedSmallInteger('position');
            $table->string('title', 150);
            // App\Enums\LessonType.
            $table->string('type', 20);
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            // Up to five short statements.
            $table->json('objectives')->nullable();
            $table->text('body')->nullable();
            // For staff only: never part of what a learner is shown.
            $table->text('instructor_guidance')->nullable();
            // Kept for external link lessons only.
            $table->string('url', 2048)->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'course_module_id', 'position']);

            $table->foreign(['course_id', 'course_module_id'], 'lessons_module_in_course_foreign')
                ->references(['course_id', 'id'])
                ->on('course_modules')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('course_modules');
    }
};
