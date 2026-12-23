<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Every saved state of a lesson (CRS-15): `lesson_revisions` holds the
 * lesson as it was saved, numbered with the lesson's change counter, and
 * `lesson_revision_images` the image files that state names, so a restored
 * revision still has its pictures. Both belong to one organization and
 * point at their parent by composite foreign key (TEN-06).
 *
 * Lessons that already exist get revision 1 with no author.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_revisions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignForOrganization('lesson_id', 'lessons');
            // The lesson's change counter at this save; never reused.
            $table->unsignedInteger('number');
            // Empty for lessons that existed before revisions were kept.
            $table->foreignId('saved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('restored_from')->nullable();
            $table->string('title', 150);
            $table->string('type', 20);
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->json('objectives')->nullable();
            $table->json('body')->nullable();
            $table->text('instructor_guidance')->nullable();
            $table->string('url', 2048)->nullable();
            $table->timestamp('created_at');

            $table->unique(['organization_id', 'id']);
            $table->unique(['lesson_id', 'number']);
        });

        Schema::create('lesson_revision_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            // Written out because the generated name of this key would be
            // longer than the database allows.
            $table->foreignId('lesson_revision_id');
            $table->foreign(['organization_id', 'lesson_revision_id'], 'lesson_revision_images_revision_foreign')
                ->references(['organization_id', 'id'])
                ->on('lesson_revisions')
                ->restrictOnDelete();
            $table->foreignForOrganization('media_file_id', 'media_files');
            $table->timestamp('created_at');

            $table->unique(['organization_id', 'id']);
            $table->unique(['lesson_revision_id', 'media_file_id']);
        });

        $this->backfill();
    }

    /**
     * Give every lesson that has no revision yet its first one, as the
     * lesson is now, with no author.
     */
    public function backfill(): void
    {
        DB::table('lessons')->whereNotIn('id', DB::table('lesson_revisions')->select('lesson_id'))->orderBy('id')->chunkById(200, function ($lessons): void {
            foreach ($lessons as $lesson) {
                $revision = DB::table('lesson_revisions')->insertGetId([
                    'public_id' => (string) Str::ulid(),
                    'organization_id' => $lesson->organization_id,
                    'lesson_id' => $lesson->id,
                    'number' => $lesson->lock_version,
                    'saved_by' => null,
                    'restored_from' => null,
                    'title' => $lesson->title,
                    'type' => $lesson->type,
                    'estimated_minutes' => $lesson->estimated_minutes,
                    'objectives' => $lesson->objectives,
                    'body' => $lesson->body,
                    'instructor_guidance' => $lesson->instructor_guidance,
                    'url' => $lesson->url,
                    'created_at' => $lesson->updated_at ?? now(),
                ]);

                // The images the lesson uses now are the ones this state names.
                foreach (DB::table('lesson_images')->where('lesson_id', $lesson->id)->pluck('media_file_id') as $file) {
                    DB::table('lesson_revision_images')->insert([
                        'organization_id' => $lesson->organization_id,
                        'lesson_revision_id' => $revision,
                        'media_file_id' => $file,
                        'created_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_revision_images');
        Schema::dropIfExists('lesson_revisions');
    }
};
