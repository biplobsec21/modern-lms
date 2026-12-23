<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The life of a course (CRS-08, CRS-09, CRS-15). Publishing copies a course
 * into a version: its details on `course_versions`, its outline in
 * `course_version_modules` and `course_version_lessons`, and the image
 * files its lesson bodies use in `course_version_images`. A version is
 * written once and never changed. `course_events` is the course's history
 * of lifecycle steps. Every table belongs to one organization and points at
 * its parent by composite foreign key (TEN-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_versions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_id', 'courses');
            $table->unsignedSmallInteger('number');
            $table->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('published_at');
            $table->string('note', 500)->nullable();
            // The course's details as they were at publication.
            $table->string('title', 150);
            $table->string('code', 30);
            $table->text('description')->nullable();
            $table->string('level', 60)->nullable();
            $table->string('language', 12);
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('category_name', 80)->nullable();
            $table->json('outcomes');
            // SHA-256 of everything a version holds; the working copy is
            // compared with it to say "unpublished changes".
            $table->char('content_hash', 64);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['course_id', 'number']);
        });

        Schema::create('course_version_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_version_id', 'course_versions');
            // The public id of the module it was copied from: the same in
            // every version that holds that module.
            $table->char('module_key', 26);
            $table->unsignedSmallInteger('position');
            $table->string('title', 150);
            $table->text('summary')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['course_version_id', 'module_key']);
            // What version lessons point at, so module and version agree.
            $table->unique(['course_version_id', 'id']);
        });

        Schema::create('course_version_lessons', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_version_id', 'course_versions');
            // Written out because the generated name of this key would be
            // longer than the database allows.
            $table->foreignId('course_version_module_id');
            $table->foreign(['organization_id', 'course_version_module_id'], 'course_version_lessons_module_in_organization_foreign')
                ->references(['organization_id', 'id'])
                ->on('course_version_modules')
                ->restrictOnDelete();
            // The public id of the lesson it was copied from (CRS-09).
            $table->char('lesson_key', 26);
            $table->unsignedSmallInteger('position');
            $table->string('title', 150);
            $table->string('type', 20);
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->json('objectives')->nullable();
            $table->json('body')->nullable();
            $table->text('instructor_guidance')->nullable();
            $table->string('url', 2048)->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['course_version_id', 'lesson_key']);
            $table->index(['organization_id', 'course_version_module_id', 'position'], 'course_version_lessons_module_position_index');

            $table->foreign(['course_version_id', 'course_version_module_id'], 'course_version_lessons_module_in_version_foreign')
                ->references(['course_version_id', 'id'])
                ->on('course_version_modules')
                ->restrictOnDelete();
        });

        Schema::create('course_version_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_version_id', 'course_versions');
            $table->foreignForOrganization('media_file_id', 'media_files');
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['course_version_id', 'media_file_id']);
        });

        Schema::create('course_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_id', 'courses');
            $table->string('type', 20);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('note', 500)->nullable();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->foreignForOrganization('course_version_id', 'course_versions', nullable: true);
            $table->timestamp('created_at');

            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'course_id', 'id']);
        });

        Schema::table('courses', function (Blueprint $table) {
            // Set when the first version exists; "has a version" is this.
            $table->foreignForOrganization('latest_version_id', 'course_versions', nullable: true);
            // A review is open while review_requested_at is set.
            $table->foreignId('review_requested_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('review_requested_at')->nullable();
            $table->string('review_note', 500)->nullable();

            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['organization_id', 'latest_version_id']);
            $table->dropForeign(['review_requested_by']);
            $table->dropIndex(['organization_id', 'status']);
            $table->dropColumn(['latest_version_id', 'review_requested_by', 'review_requested_at', 'review_note']);
        });

        Schema::dropIfExists('course_events');
        Schema::dropIfExists('course_version_images');
        Schema::dropIfExists('course_version_lessons');
        Schema::dropIfExists('course_version_modules');
        Schema::dropIfExists('course_versions');
    }
};
