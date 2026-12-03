<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Users get a public identifier for addresses and page data (TEN-11) and
     * remember the organization they used last. That column is a landing hint
     * only; access is always decided from an active membership.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->ulid('public_id')->unique()->after('id');

            $table->foreignId('current_organization_id')
                ->nullable()
                ->after('password')
                ->constrained('organizations')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_organization_id');
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }
};
