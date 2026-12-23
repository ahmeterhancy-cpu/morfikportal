<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ops_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action', 50);
            $table->string('status', 20); // success | failed | denied | throttled
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->mediumText('output')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ops_logs');
    }
};
