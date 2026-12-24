<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satış yönetimi (rsanal karşılaştırması): sipariş yönetici notu ve iade kaydı,
 * sipariş işlem geçmişi (order_events), kupon iç notu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('admin_note')->nullable()->after('customer_note');
            $table->timestamp('refunded_at')->nullable()->after('cancelled_at');
            $table->foreignId('refunded_by')->nullable()->after('refunded_at')->constrained('users')->nullOnDelete();
            $table->string('refund_reason', 255)->nullable()->after('refunded_by');
            $table->string('refund_reference', 100)->nullable()->after('refund_reason');
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['order_id', 'id']);
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->string('note', 255)->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $table) => $table->dropColumn('note'));
        Schema::dropIfExists('order_events');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refunded_by');
            $table->dropColumn(['admin_note', 'refunded_at', 'refund_reason', 'refund_reference']);
        });
    }
};
