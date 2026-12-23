<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ürün satışı: dijital (indirilebilir dosya, e-kitap dahil) ve fiziksel (kargolu, stoklu).
 * Siparişe kargo ücreti, teslimat adresi ve kargo takibi eklenir.
 * Mevcut kitaplar e-kitap ürünü olarak taşınır (fiyat/dosya girilene kadar "yakında").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('type', 20)->default('digital')->index(); // digital | physical
            $table->boolean('is_book')->default(false)->index();
            $table->string('author')->nullable();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('compare_price')->nullable();
            $table->string('cover_path')->nullable();
            // Dijital dosya: özel diskte (storage/app/private/products), herkese açık değil
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('stock')->nullable(); // fiziksel ürün stoğu
            $table->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('share_system_pct')->nullable();
            $table->unsignedTinyInteger('share_manager_pct')->nullable();
            $table->unsignedTinyInteger('share_instructor_pct')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('shipping_total')->default(0)->after('discount_total');
            $table->json('shipping')->nullable()->after('billing'); // teslimat adresi
            $table->string('shipping_status', 20)->nullable()->after('shipping'); // pending | shipped
            $table->string('carrier', 60)->nullable()->after('shipping_status');
            $table->string('tracking_number', 80)->nullable()->after('carrier');
            $table->timestamp('shipped_at')->nullable()->after('tracking_number');
        });

        // Kitaplar → e-kitap ürünü
        foreach (DB::table('books')->orderBy('id')->get() as $book) {
            $slug = $book->slug;
            if (DB::table('products')->where('slug', $slug)->exists()) {
                $slug .= '-'.$book->id;
            }
            DB::table('products')->insert([
                'title' => $book->title, 'slug' => $slug, 'type' => 'digital', 'is_book' => true, 'author' => $book->author,
                'summary' => $book->summary, 'cover_path' => $book->cover_path, 'is_published' => $book->is_published,
                'sort_order' => $book->sort_order, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['shipping_total', 'shipping', 'shipping_status', 'carrier', 'tracking_number', 'shipped_at']));
        Schema::dropIfExists('products');
    }
};
