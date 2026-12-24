<?php

use App\Actions\Community\AnonymizeUser;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('hesabı kapatılan (anonimleştirilen) kullanıcının siparişleri yönetimde hatasız görünür', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = User::where('email', 'yonetici@demo.test')->first();
    $student = User::factory()->create(['name' => 'Silinecek Öğrenci']);
    $order = Order::factory()->paid()->create(['user_id' => $student->id, 'total' => 150000]);

    app(AnonymizeUser::class)->handle($student);
    expect($student->fresh()->trashed())->toBeTrue()
        ->and($order->fresh()->user)->not->toBeNull();

    $this->actingAs($admin)->get('/yonetim/siparisler')->assertOk()->assertDontSee('Silinecek Öğrenci');
    $this->actingAs($admin)->get('/yonetim/siparisler/'.$order->id)->assertOk();
    $this->actingAs($admin)->get('/yonetim')->assertOk();
    $this->actingAs($admin)->get('/yonetim/raporlar')->assertOk();
});
