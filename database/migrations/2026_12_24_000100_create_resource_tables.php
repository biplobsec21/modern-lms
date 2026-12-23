<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The resource library (RES-01 to RES-06): a resource is the library entry,
 * and each file, address or edition it has had is one of its versions.
 * Superseding adds a version; earlier ones stay as they were (RES-05).
 *
 * Every table belongs to one organization and every link is a composite
 * foreign key, so the database refuses a reference into another
 * organization (TEN-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            // App\Enums\ResourceKind; never changes.
            $table->string('kind', 20);
            // App\Enums\ResourceType: what the list filters by. Follows the current version.
            $table->string('type', 20);
            $table->string('title', 200);
            $table->string('author', 200)->nullable();
            $table->text('description')->nullable();
            // A key of config('lms.course_languages').
            $table->string('language', 12)->nullable();
            $table->string('audience', 120)->nullable();
            $table->text('rights_note')->nullable();
            // Set once the first version is written; the key follows below.
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            // The change counter of edit conflicts (CRS-15).
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'title']);
            $table->index(['organization_id', 'type']);
            $table->index(['organization_id', 'added_by']);
        });

        Schema::create('resource_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('resource_id', 'resources');
            $table->unsignedInteger('number');
            $table->string('label', 40)->nullable();
            $table->date('published_on')->nullable();
            // An ISBN or a catalog number: a new edition has a new one.
            $table->string('identifier', 60)->nullable();
            // The file of a file resource. Its name and size are copied, so
            // the history reads the same whatever happens to the file record.
            $table->foreignForOrganization('media_file_id', 'media_files', nullable: true);
            $table->string('file_name')->nullable();
            $table->string('file_extension', 12)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            // The address of a link.
            $table->string('url', 2000)->nullable();
            // What changed; empty for the first version.
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['resource_id', 'number']);
            $table->index(['organization_id', 'identifier']);
        });

        Schema::table('resources', function (Blueprint $table) {
            $table->foreign(['organization_id', 'current_version_id'], 'resources_current_version_foreign')
                ->references(['organization_id', 'id'])
                ->on('resource_versions')
                ->restrictOnDelete();
        });

        Schema::create('resource_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('resource_id', 'resources');
            $table->foreignForOrganization('tag_id', 'tags');
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['resource_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        $this->releaseFiles();

        Schema::dropIfExists('resource_tags');

        Schema::table('resources', function (Blueprint $table) {
            $table->dropForeign('resources_current_version_foreign');
        });

        Schema::dropIfExists('resource_versions');
        Schema::dropIfExists('resources');
    }

    /**
     * Without the library nothing uses its files: they are handed to the
     * file cleanup, which removes them. The "resource" file purpose must
     * stay in the code until it has, because the records still name it.
     */
    public function releaseFiles(): void
    {
        DB::table('media_files')->where('purpose', 'resource')->update(['attached_at' => null]);
    }
};
