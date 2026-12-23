<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('payout_iban')->nullable();          // şifreli saklanır (User cast)
            $table->string('payout_holder', 150)->nullable();
        });

        // Ürün bazlı pay oranı (yüzde). null = Ayarlar'daki varsayılan.
        foreach (['courses', 'consulting_packages'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->unsignedTinyInteger('share_system_pct')->nullable();
                $table->unsignedTinyInteger('share_manager_pct')->nullable();
                $table->unsignedTinyInteger('share_instructor_pct')->nullable();
                if ($name === 'consulting_packages') {
                    $table->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount');                          // kuruş
            $table->string('iban_snapshot', 60)->nullable();
            $table->string('reference', 120)->nullable();       // havale açıklaması / dekont no
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        Schema::create('earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('earnings')->nullOnDelete();
            $table->string('party', 12);                        // instructor | manager | system | pool
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 16)->default('sale');        // sale | subscription | adjustment
            $table->integer('base_amount')->default(0);          // ödenen tutar (kupon düşülmüş), kuruş
            $table->unsignedTinyInteger('pct')->default(0);
            $table->integer('amount');                           // işaretli kuruş (iade düzeltmesi negatif)
            $table->string('status', 12)->default('open');      // open | paid | reversed | distributed
            $table->timestamp('available_at')->nullable();
            $table->foreignId('payout_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['party', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('earnings');
        Schema::dropIfExists('payouts');
        Schema::table('consulting_packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instructor_id');
            $table->dropColumn(['share_system_pct', 'share_manager_pct', 'share_instructor_pct']);
        });
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn(['share_system_pct', 'share_manager_pct', 'share_instructor_pct']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['payout_iban', 'payout_holder']));
    }
};
