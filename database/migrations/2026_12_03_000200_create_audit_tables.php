<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The audit trail (AUD-01..09).
 *
 * - audit_logs: organization history, owned by the organization (TEN-01).
 * - platform_audit_logs: account and sign-in history, which belongs to a
 *   person rather than to one organization.
 * - audit_chain_heads: the last link of each hash chain (AUD-07).
 *
 * Actor and subject are snapshots without foreign keys: a foreign key with
 * "null on delete" would update audit rows, which the triggers refuse, and
 * "restrict" would block deleting an account.
 *
 * The triggers make both audit tables append-only (AUD-03, AUD-07). A delete
 * is allowed only in a session that set @lms_audit_retention = 1, which the
 * retention run does on its own connection. In production the application
 * account has no UPDATE or DELETE grant on these tables at all (OPS-13).
 */
return new class extends Migration
{
    private const array AUDIT_TABLES = ['audit_logs', 'platform_audit_logs'];

    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $this->entryColumns($table);

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'sequence']);
            $table->index(['organization_id', 'occurred_at']);
            $table->index(['organization_id', 'actor_public_id', 'occurred_at']);
            $table->index(['organization_id', 'action', 'occurred_at']);
            $table->index(['organization_id', 'subject_type', 'subject_public_id']);
        });

        Schema::create('platform_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $this->entryColumns($table);
            // The mobile number as entered on a failed sign-in.
            $table->string('identifier', 32)->nullable();

            $table->unique('sequence');
            $table->index('occurred_at');
            $table->index(['actor_public_id', 'occurred_at']);
            $table->index(['action', 'occurred_at']);
            $table->index(['subject_type', 'subject_public_id']);
        });

        Schema::create('audit_chain_heads', function (Blueprint $table) {
            // "org:{id}" or "platform".
            $table->string('chain', 40)->primary();
            $table->unsignedBigInteger('sequence');
            $table->char('hash', 64);
            $table->timestamps();
        });

        // The platform chain exists from the start; organization chains start
        // with their first entry.
        DB::table('audit_chain_heads')->insert([
            'chain' => 'platform',
            'sequence' => 0,
            'hash' => str_repeat('0', 64),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (self::AUDIT_TABLES as $table) {
            DB::unprepared(<<<SQL
                CREATE TRIGGER {$table}_append_only_update BEFORE UPDATE ON {$table}
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit entries are append-only.'
                SQL);

            DB::unprepared(<<<SQL
                CREATE TRIGGER {$table}_append_only_delete BEFORE DELETE ON {$table}
                FOR EACH ROW
                BEGIN
                    IF COALESCE(@lms_audit_retention, 0) <> 1 THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit entries can only be removed by the retention run.';
                    END IF;
                END
                SQL);
        }
    }

    public function down(): void
    {
        foreach (self::AUDIT_TABLES as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_append_only_update");
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_append_only_delete");
        }

        Schema::dropIfExists('audit_chain_heads');
        Schema::dropIfExists('platform_audit_logs');
        Schema::dropIfExists('audit_logs');
    }

    private function entryColumns(Blueprint $table): void
    {
        // Position in this entry's hash chain, without gaps.
        $table->unsignedBigInteger('sequence');
        $table->string('action', 64);

        $table->string('actor_type', 10);
        $table->unsignedBigInteger('actor_id')->nullable();
        $table->ulid('actor_public_id')->nullable();
        $table->string('actor_name')->nullable();

        $table->string('subject_type', 40)->nullable();
        $table->string('subject_public_id', 64)->nullable();
        $table->string('subject_label')->nullable();

        $table->json('changes')->nullable();
        $table->text('reason')->nullable();
        $table->json('metadata')->nullable();

        $table->string('request_id', 64)->nullable();
        $table->string('ip_address', 45)->nullable();
        $table->string('user_agent', 512)->nullable();
        // Filled once impersonation and support grants exist (1.9, AUD-08).
        $table->unsignedBigInteger('impersonator_id')->nullable();
        $table->unsignedBigInteger('support_grant_id')->nullable();

        $table->dateTime('occurred_at', 6);
        $table->unsignedSmallInteger('key_version');
        $table->char('previous_hash', 64);
        $table->char('hash', 64);
    }
};
