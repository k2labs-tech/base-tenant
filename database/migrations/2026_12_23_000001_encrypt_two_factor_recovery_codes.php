<?php

use Base\Tenant\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Encrypt the recovery codes the package stored as plain JSON.
     *
     * Each code gets a user past two-factor authentication, so a readable
     * copy of the column was a way into every account that had it on. The
     * codes themselves do not change: users keep the ones they saved.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'two_factor_recovery_codes')) {
            return;
        }

        DB::table('users')
            ->whereNotNull('two_factor_recovery_codes')
            ->orderBy('id')
            ->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    if (User::recoveryCodesAreEncrypted($user->two_factor_recovery_codes)) {
                        continue;
                    }

                    DB::table('users')->where('id', $user->id)->update([
                        'two_factor_recovery_codes' => encrypt($user->two_factor_recovery_codes),
                    ]);
                }
            });
    }

    /**
     * Back to plain JSON, which is what the package read before.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('users', 'two_factor_recovery_codes')) {
            return;
        }

        DB::table('users')
            ->whereNotNull('two_factor_recovery_codes')
            ->orderBy('id')
            ->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    $codes = User::decodeRecoveryCodes($user->two_factor_recovery_codes);

                    DB::table('users')->where('id', $user->id)->update([
                        'two_factor_recovery_codes' => $codes === null ? null : json_encode($codes),
                    ]);
                }
            });
    }
};
