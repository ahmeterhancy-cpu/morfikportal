<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('email_verification_code', 100)->nullable(); // hash
            $table->timestamp('email_verification_expires_at')->nullable();
            $table->unsignedTinyInteger('email_verification_attempts')->default(0);
            $table->timestamp('last_login_at')->nullable();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['phone', 'bio', 'avatar_path', 'email_verification_code', 'email_verification_expires_at', 'email_verification_attempts', 'last_login_at']);
        });
    }
};
