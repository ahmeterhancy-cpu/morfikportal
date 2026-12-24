<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Danışmanlık randevuları (rsanal karşılaştırması): müsaitlik kuralında ara süre ve aç/kapa,
 * randevuda oluşturan kişi (elle randevu), erteleme sayacı ve iptal izi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('availability_rules', function (Blueprint $table) {
            $table->unsignedSmallInteger('buffer_minutes')->default(0)->after('slot_minutes');
            $table->boolean('is_active')->default(true)->after('buffer_minutes');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('consulting_credit_id')->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('reschedule_count')->default(0)->after('notes');
            $table->timestamp('rescheduled_at')->nullable()->after('reschedule_count');
            $table->timestamp('cancelled_at')->nullable()->after('rescheduled_at');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['reschedule_count', 'rescheduled_at', 'cancelled_at']);
        });

        Schema::table('availability_rules', function (Blueprint $table) {
            $table->dropColumn(['buffer_minutes', 'is_active']);
        });
    }
};
