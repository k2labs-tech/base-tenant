<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The secret is stored encrypted, and an encrypted 32-character secret
     * comes out between about 250 and 270 characters: json_encode escapes
     * every "/" in the base64 payload, so the length changes from one secret
     * to the next. A varchar(255) refused roughly half of them, and turning
     * on two-factor authentication failed at random on MySQL. Fortify uses
     * text for the same column.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'two_factor_secret')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->change();
        });
    }

    /**
     * Going back cannot keep a secret longer than 255 characters, so those
     * users lose two-factor authentication and have to turn it on again.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('users', 'two_factor_secret')) {
            return;
        }

        DB::table('users')
            ->whereRaw('LENGTH(two_factor_secret) > 255')
            ->update([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('two_factor_secret')->nullable()->change();
        });
    }
};
