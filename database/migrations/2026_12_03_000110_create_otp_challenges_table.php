<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('otp_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mobile', 20); // E.164
            $table->string('purpose', 40);
            $table->string('code_hash', 64); // keyed hash, never the readable code
            $table->dateTime('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('consumed_at')->nullable();
            $table->dateTime('invalidated_at')->nullable();
            $table->dateTime('last_sent_at');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            // Also serves lookups by mobile alone (leftmost column).
            $table->index(['mobile', 'purpose']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('otp_challenges');
    }
};
