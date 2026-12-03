<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Invitations are addressed to an existing account by mobile number, not to
 * an email address (ORG-06, SEC-16). Each pending email invitation moves to
 * the account using that email; one no account matches could never be
 * accepted any more and is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->foreignId('invitee_id')->nullable()->after('organization_id')->constrained('users')->cascadeOnDelete();
            $table->string('mobile', 20)->nullable()->after('invitee_id');
            $table->timestamp('last_sent_at')->nullable()->after('expires_at');
        });

        DB::table('invitations')->orderBy('id')->each(function (object $invitation): void {
            $invitee = DB::table('users')
                ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $invitation->email)])
                ->first(['id', 'mobile']);

            if ($invitee === null || $invitee->mobile === null) {
                return;
            }

            DB::table('invitations')->where('id', $invitation->id)->update([
                'invitee_id' => $invitee->id,
                'mobile' => $invitee->mobile,
                'last_sent_at' => $invitation->created_at,
            ]);
        });

        $deleted = DB::table('invitations')->whereNull('invitee_id')->delete();

        if ($deleted > 0 && app()->runningInConsole()) {
            fwrite(STDOUT, "  Deleted {$deleted} email invitation(s) that no account matches.\n");
        }

        Schema::table('invitations', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'email']);
            $table->dropColumn('email');
            $table->foreignId('invitee_id')->nullable(false)->change();
            $table->string('mobile', 20)->nullable(false)->change();
            $table->index(['organization_id', 'invitee_id']);
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('email')->default('')->after('code');
        });

        DB::table('invitations')->orderBy('id')->each(function (object $invitation): void {
            DB::table('invitations')->where('id', $invitation->id)->update([
                'email' => (string) DB::table('users')->where('id', $invitation->invitee_id)->value('email'),
            ]);
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->string('email')->change();
            $table->index(['organization_id', 'email']);
            $table->dropIndex(['organization_id', 'invitee_id']);
            $table->dropConstrainedForeignId('invitee_id');
            $table->dropColumn(['mobile', 'last_sent_at']);
        });
    }
};
