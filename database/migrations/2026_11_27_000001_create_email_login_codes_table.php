<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Six-digit codes mailed to sign somebody in, or to confirm a second factor.
 *
 * The code is stored as a keyed hash: six digits are a small space, so a plain
 * hash of a leaked row would be reversed in a moment. Attempts are counted on
 * the row because the limit belongs to the code, not to a cache a restart
 * empties.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_login_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('user_id');
            $table->string('email');
            $table->string('purpose', 20);

            $table->string('code', 64);
            $table->unsignedTinyInteger('attempts')->default(0);

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_login_codes');
    }
};
