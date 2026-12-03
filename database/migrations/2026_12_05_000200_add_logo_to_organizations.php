<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The organization's logo (ORG-09, ORG-13 in part): a clean stored file of
 * the same organization. The composite key makes the database refuse a logo
 * that belongs to another organization (TEN-06), and a file in use cannot be
 * deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->unsignedBigInteger('logo_media_file_id')->nullable()->after('locale');

            $table->foreign(['id', 'logo_media_file_id'], 'organizations_logo_media_file_foreign')
                ->references(['organization_id', 'id'])
                ->on('media_files')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropForeign('organizations_logo_media_file_foreign');
            $table->dropIndex('organizations_logo_media_file_foreign');
            $table->dropColumn('logo_media_file_id');
        });
    }
};
