<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stored file records, kept apart from the bytes (RES-08, SEC-08, TEN-08).
 * The bytes live on the private "files" disk under the organization's own
 * prefix; consumers reference a file by composite foreign key (TEN-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('purpose', 40);
            $table->string('disk', 40);
            $table->string('path', 255)->unique();
            $table->string('original_name', 255);
            $table->string('extension', 16);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size');
            $table->char('checksum', 64);
            $table->string('scan_state', 16)->default('pending');
            $table->string('scan_detail', 255)->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('attached_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['scan_state', 'created_at']);
            $table->index(['organization_id', 'purpose', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
