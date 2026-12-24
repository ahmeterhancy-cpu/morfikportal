<?php

use App\Enums\CourseType;
use App\Enums\OrderStatus;
use App\Models\Appointment;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Database\QueryException;

it('production seeder idempotent ve iskeleti oluşturur', function () {
    $this->seed(ProductionSeeder::class);
    $this->seed(ProductionSeeder::class);

    expect(App\Models\Page::where('kind', 'legal')->count())->toBe(7)
        ->and(App\Models\Page::where('kind', 'legal')->where('status', 'draft')->count())->toBe(7)
        ->and(App\Models\HomeBlock::count())->toBe(14)
        ->and(App\Models\Faq::count())->toBe(6)
        ->and(Spatie\Permission\Models\Role::count())->toBe(4)
        ->and(Course::count())->toBe(0);
});

it('demo seeder yerelde tutarlı veri üretir ve tekrar çalışır', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $ayse = User::where('email', 'ogrenci@demo.test')->first();

    expect($ayse->hasRole('ogrenci'))->toBeTrue()
        ->and($ayse->orders)->toHaveCount(6)
        ->and($ayse->enrollments)->toHaveCount(1)
        ->and($ayse->tickets)->toHaveCount(1)
        ->and($ayse->appointments)->toHaveCount(1)
        ->and($ayse->certificates)->toHaveCount(1)
        ->and($ayse->subscriptions->first()->isActive())->toBeTrue()
        ->and($ayse->consultingCredits->first()->remaining)->toBe(2)
        ->and(Order::where('status', OrderStatus::Paid)->count())->toBe(4);
});

it('polimorfik satın alınabilir takma adla çözülür', function () {
    $this->seed(DatabaseSeeder::class);

    $item = Order::where('number', 'MP-1003')->first()->items->first();

    expect($item->getRawOriginal('purchasable_type'))->toBe('course_session')
        ->and($item->purchasable)->toBeInstanceOf(CourseSession::class);
});

it('oturum kontenjanı satılan biletlerle azalır, iptal geri verir', function () {
    $session = CourseSession::factory()->create(['capacity' => 2]);
    expect($session->remainingCapacity())->toBe(2);

    $a = Ticket::create(['user_id' => User::factory()->create()->id, 'course_session_id' => $session->id, 'code' => 'T-A']);
    Ticket::create(['user_id' => User::factory()->create()->id, 'course_session_id' => $session->id, 'code' => 'T-B']);
    expect($session->remainingCapacity())->toBe(0);

    $a->update(['status' => 'cancelled']);
    expect($session->remainingCapacity())->toBe(1);

    expect(CourseSession::factory()->create(['capacity' => null])->remainingCapacity())->toBeNull();
});

it('aynı eğitmene aynı saatte ikinci randevu DB tarafından reddedilir', function () {
    $instructor = User::factory()->create();
    $at = now()->addDay()->setTime(10, 0);
    $data = fn () => ['user_id' => User::factory()->create()->id, 'instructor_id' => $instructor->id, 'starts_at' => $at, 'ends_at' => $at->copy()->addHour()];

    Appointment::create($data());
    expect(fn () => Appointment::create($data()))->toThrow(QueryException::class);
});

it('aynı ödeme referansı iki kez yazılamaz (idempotent callback)', function () {
    $order = Order::factory()->create();
    $row = ['order_id' => $order->id, 'provider' => 'tiko', 'provider_reference' => 'REF-1', 'amount' => 100];

    Payment::create($row);
    expect(fn () => Payment::create($row))->toThrow(QueryException::class);
});

it('kurs türü ve yayın kapsamı çalışır', function () {
    Course::factory()->create();
    Course::factory()->inPerson()->create();
    Course::factory()->draft()->create();

    expect(Course::published()->count())->toBe(2)
        ->and(Course::first()->type)->toBe(CourseType::Online)
        ->and(Course::first()->isOnline())->toBeTrue();
});
