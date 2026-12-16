<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Null separators mean "write numbers the way my language does".
     *
     * The columns defaulted to `,` and `.`, so every user looked as if they
     * had picked the Spanish format and English speakers read 1.234,56. Rows
     * still holding that exact pair go back to null: a deliberate choice of
     * it cannot be told apart from the default, and a Spanish speaker still
     * gets it from their language.
     */
    public function up(): void
    {
        if (! Schema::hasColumns('users', ['decimals_separator', 'thousands_separator'])) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('decimals_separator', 1)->nullable()->default(null)->change();
            $table->string('thousands_separator', 1)->nullable()->default(null)->change();
        });

        DB::table('users')
            ->where('decimals_separator', ',')
            ->where('thousands_separator', '.')
            ->update(['decimals_separator' => null, 'thousands_separator' => null]);
    }

    public function down(): void
    {
        if (! Schema::hasColumns('users', ['decimals_separator', 'thousands_separator'])) {
            return;
        }

        DB::table('users')->whereNull('decimals_separator')->update(['decimals_separator' => ',']);
        DB::table('users')->whereNull('thousands_separator')->update(['thousands_separator' => '.']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('decimals_separator', 1)->nullable(false)->default(',')->change();
            $table->string('thousands_separator', 1)->nullable(false)->default('.')->change();
        });
    }
};
