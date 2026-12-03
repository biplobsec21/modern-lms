<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Support grants (PRV-16, ROL-12): platform staff reach an organization's
 * data only while an owner-approved, time-boxed grant is active. Owned by the
 * organization, so it sees every grant, past and present.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_grants', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->unsignedTinyInteger('duration_hours');
            $table->timestamp('requested_at');
            // pending, approved, denied, cancelled, ended. Lapsed and expired
            // are derived from the clock, so no scheduler is needed.
            $table->string('status', 16)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('end_reason', 24)->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            // Admission: the holder's approved grant for this organization.
            $table->index(['organization_id', 'requested_by', 'status', 'ends_at']);
            $table->index(['requested_by', 'requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_grants');
    }
};
