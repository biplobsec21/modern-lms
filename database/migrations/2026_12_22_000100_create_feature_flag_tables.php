<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature flags for the optional modules (ORG-11, spec section 5.1).
 *
 * A row exists only once someone has set the flag: no row means "use the
 * level above". platform_feature_flags is platform-wide (config/tenancy.php
 * lists it as global); organization_feature_flags holds each organization's
 * own choice. Course flags and organization locks over courses come with
 * courses, in their own table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_feature_flags', function (Blueprint $table) {
            $table->id();
            // A key of App\Enums\Feature. Rows of a removed key are ignored.
            $table->string('feature', 64)->unique();
            $table->boolean('enabled');
            // Locked: every organization has the platform's state.
            $table->boolean('locked')->default(false);
            $table->timestamps();
        });

        Schema::create('organization_feature_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('feature', 64);
            $table->boolean('enabled');
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'feature']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_feature_flags');
        Schema::dropIfExists('platform_feature_flags');
    }
};
