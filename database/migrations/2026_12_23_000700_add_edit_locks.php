<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A change counter on the records people edit in forms: a course's details,
 * a module and a lesson. A form sends the counter it loaded, and a save
 * based on an out-of-date copy is refused instead of overwriting someone
 * else's work. It is not called "version": a course's versions are its
 * publications.
 */
return new class extends Migration
{
    private const array TABLES = ['courses', 'course_modules', 'lessons'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('lock_version')->default(1);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('lock_version');
            });
        }
    }
};
