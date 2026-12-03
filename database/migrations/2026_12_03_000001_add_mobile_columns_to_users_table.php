<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('mobile', 20)->nullable()->after('email');
            $table->timestamp('mobile_verified_at')->nullable()->after('mobile');
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->timestamp('first_signed_in_at')->nullable()->after('must_change_password');
        });

        // Rows that predate the column get a unique placeholder in the
        // reserved block +88013000xxxxx so the column can become required.
        DB::table('users')->whereNull('mobile')->orderBy('id')->lazyById()->each(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update([
                'mobile' => '+88013000'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('mobile', 20)->nullable(false)->change();
            $table->unique('mobile');
            $table->string('email')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Email becomes required again; accounts created without one get a placeholder.
        DB::table('users')->whereNull('email')->orderBy('id')->lazyById()->each(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update([
                'email' => 'user-'.$user->id.'@placeholder.invalid',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->dropUnique(['mobile']);
            $table->dropColumn(['mobile', 'mobile_verified_at', 'must_change_password', 'first_signed_in_at']);
        });
    }
};
