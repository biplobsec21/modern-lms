<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Programs (CRS-03): an ordered set of the organization's courses, with
 * program outcomes and stored rules for how the program is taken and what
 * completes it. Nothing evaluates the rules yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->string('code', 30);
            $table->text('description')->nullable();
            // App\Enums\ProgramStatus: only "draft" until the lifecycle exists.
            $table->string('status', 20)->default('draft');
            // App\Enums\ProgramSequencing.
            $table->string('sequencing', 20)->default('any_order');
            // Electives needed to complete, beside every required course.
            $table->unsignedSmallInteger('electives_required')->default(0);
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'title']);
        });

        Schema::create('program_outcomes', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('program_id', 'programs');
            $table->unsignedSmallInteger('position');
            $table->string('statement', 500);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'program_id', 'position']);
        });

        Schema::create('program_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('program_id', 'programs');
            $table->foreignForOrganization('course_id', 'courses');
            $table->unsignedSmallInteger('position');
            $table->boolean('required')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['program_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_courses');
        Schema::dropIfExists('program_outcomes');
        Schema::dropIfExists('programs');
    }
};
