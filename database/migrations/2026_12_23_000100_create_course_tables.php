<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Courses and what describes them (CRS-01, CRS-02): categories, outcomes,
 * tags, prerequisites and instructors. Every table belongs to one
 * organization and every link between them is a composite foreign key, so
 * the database refuses a reference into another organization (TEN-06).
 *
 * People are referenced by user, as elsewhere; whether they may act is
 * decided by an active membership when the page or the change is asked for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            // The default collations compare case-insensitively, so this also
            // refuses "construction" next to "Construction".
            $table->unique(['organization_id', 'name']);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->string('code', 30);
            $table->text('description')->nullable();
            $table->string('level', 60)->nullable();
            // A key of config('lms.course_languages').
            $table->string('language', 12);
            $table->unsignedInteger('duration_minutes')->nullable();
            // App\Enums\CourseStatus: only "draft" until the lifecycle exists (CRS-08).
            $table->string('status', 20)->default('draft');
            $table->foreignForOrganization('course_category_id', 'course_categories', nullable: true);
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'title']);
            $table->index(['organization_id', 'owner_id']);
        });

        Schema::create('course_outcomes', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_id', 'courses');
            $table->unsignedSmallInteger('position');
            $table->string('statement', 500);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'course_id', 'position']);
        });

        // Shared by the organization; resources will link to it too (RES-02).
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 40);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'name']);
        });

        Schema::create('course_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_id', 'courses');
            $table->foreignForOrganization('tag_id', 'tags');
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['course_id', 'tag_id']);
        });

        Schema::create('course_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_id', 'courses');
            $table->foreignForOrganization('prerequisite_id', 'courses');
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['course_id', 'prerequisite_id']);
        });

        DB::statement('ALTER TABLE course_prerequisites ADD CONSTRAINT course_prerequisites_not_itself CHECK (course_id <> prerequisite_id)');

        Schema::create('course_instructors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('course_id', 'courses');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['course_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_instructors');
        Schema::dropIfExists('course_prerequisites');
        Schema::dropIfExists('course_tags');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('course_outcomes');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('course_categories');
    }
};
