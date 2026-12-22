<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->json('features')->nullable()->after('description');            // plan kartındaki madde listesi
            $table->unsignedTinyInteger('member_discount')->default(0)->after('includes_all_courses'); // % — mağaza ürünleri ve online eğitimlerde
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['features', 'member_discount']);
        });
    }
};
