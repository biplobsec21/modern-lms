<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves each membership's role and each invitation's role to the permission
 * package's roles (ROL-04): owner -> owner, admin -> administrator,
 * member -> learner. Memberships keep only their status afterwards.
 *
 * An invitation keeps its role while pending; deleting a custom role is
 * refused while a pending invitation offers it, so only answered
 * invitations ever lose theirs (null on delete).
 */
return new class extends Migration
{
    private const MAP = ['owner' => 'owner', 'admin' => 'administrator', 'member' => 'learner'];

    public function up(): void
    {
        $roles = DB::table('roles')->whereNull('organization_id')->pluck('id', 'name');
        $userType = (new User)->getMorphClass();

        DB::table('organization_memberships')->orderBy('id')->each(function (object $membership) use ($roles, $userType): void {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $roles[self::MAP[$membership->role] ?? 'learner'],
                'model_type' => $userType,
                'model_id' => $membership->user_id,
                'organization_id' => $membership->organization_id,
            ]);
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('email')->constrained()->nullOnDelete();
        });

        foreach (self::MAP as $old => $new) {
            DB::table('invitations')->where('role', $old)->update(['role_id' => $roles[$new]]);
        }

        DB::table('invitations')->whereNull('role_id')->update(['role_id' => $roles['learner']]);

        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        Schema::table('organization_memberships', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        $names = DB::table('roles')->pluck('name', 'id');
        $back = array_flip(self::MAP);

        Schema::table('organization_memberships', function (Blueprint $table) {
            $table->string('role', 40)->default('member')->after('user_id');
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->string('role', 40)->default('member')->after('email');
        });

        // Owner and administrator map back; any other role becomes member.
        DB::table('model_has_roles')->orderBy('organization_id')->orderBy('model_id')->each(function (object $row) use ($names, $back): void {
            $role = $back[$names[$row->role_id] ?? ''] ?? 'member';

            if ($role === 'member') {
                return;
            }

            $current = DB::table('organization_memberships')
                ->where('organization_id', $row->organization_id)
                ->where('user_id', $row->model_id)
                ->value('role');

            if ($current !== 'owner') {
                DB::table('organization_memberships')
                    ->where('organization_id', $row->organization_id)
                    ->where('user_id', $row->model_id)
                    ->update(['role' => $role]);
            }
        });

        DB::table('invitations')->orderBy('id')->each(function (object $invitation) use ($names, $back): void {
            DB::table('invitations')->where('id', $invitation->id)->update(['role' => $back[$names[$invitation->role_id] ?? ''] ?? 'member']);
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });

        DB::table('model_has_roles')->delete();
        DB::table('roles')->whereNotNull('organization_id')->delete();
    }
};
