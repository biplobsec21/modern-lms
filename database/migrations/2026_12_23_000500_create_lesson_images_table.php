<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which lesson uses which image file (CRS-06). A lesson's body names its
 * images by file identifier; this table is what the download rule and the
 * file cleanup read, because a JSON body cannot be searched portably. A
 * file may be used by more than one lesson. Both sides are tied to the same
 * organization by composite foreign key (TEN-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('lesson_id', 'lessons');
            $table->foreignForOrganization('media_file_id', 'media_files');
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['lesson_id', 'media_file_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_images');
    }
};
