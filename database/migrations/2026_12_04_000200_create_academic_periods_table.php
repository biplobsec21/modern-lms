<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Academic and training periods of an organization (ORG-03, ORG-14).
 * Dates are calendar days in the organization's time zone. Later tables
 * (batches, grades) reference a period by composite foreign key (TEN-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_periods', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('grades_close_on');
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            // The default collations compare case-insensitively, so this also
            // refuses "2027 intake 1" next to "2027 Intake 1".
            $table->unique(['organization_id', 'name']);
            $table->index(['organization_id', 'starts_on']);
        });

        DB::statement('ALTER TABLE academic_periods ADD CONSTRAINT academic_periods_ends_after_start CHECK (ends_on >= starts_on)');
        DB::statement('ALTER TABLE academic_periods ADD CONSTRAINT academic_periods_grades_close_after_end CHECK (grades_close_on >= ends_on)');
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_periods');
    }
};
