<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A course's history also lists changes to its details (CRS-15: "who
 * changed key configuration"). `changed` holds which parts changed, as
 * keys, never the values: those are in the audit log.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_events', function (Blueprint $table) {
            $table->json('changed')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('course_events', function (Blueprint $table) {
            $table->dropColumn('changed');
        });
    }
};
