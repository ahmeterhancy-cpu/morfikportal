<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\EnrollmentSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReviewStatus;
use App\Models\Appointment;
use App\Models\AvailabilityRule;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\ConsultingCredit;
use App\Models\ConsultingPackage;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Quiz;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * YALNIZ YEREL: demo kullanıcılar, katalog ve siparişler. Canlıda çalışmaz (DatabaseSeeder korur).
 * Demo parolası hepsinde "password". Tarihler "şimdi"ye göre göreli.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ProductionSeeder::class);

        // Yerelde kayıt/ödeme denenebilsin diye yasal metinler yer tutucu içerikle yayımlanır (canlıda yapılmaz)
        \App\Models\Page::where('kind', 'legal')->update(['status' => 'published', 'published_at' => now()]);

        $users = $this->users();
        $category = Category::query()->first() ?? Category::factory()->create();

        $online = $this->onlineCourse($category, $users['egitmen']);
        $workshop = $this->workshop($category, $users['egitmen']);
        $package = $this->consulting($users['egitmen']);
        $plan = $this->plans($online);

        // Fiyatsız/dosyasız e-kitap: mağazada "Yakında" görünür
        foreach ([['demo-kitap-1', 'Demo Kitap 1'], ['demo-kitap-2', 'Demo Kitap 2']] as $i => [$slug, $title]) {
            \App\Models\Product::firstOrCreate(['slug' => $slug], ['title' => $title, 'type' => 'digital', 'is_book' => true, 'author' => '[Yazar]', 'summary' => 'Demo kitap tanıtımı.', 'cover_path' => 'seed/kitap.jpg', 'sort_order' => 90 + $i]);
        }

        Coupon::firstOrCreate(['code' => 'HOSGELDIN10'], ['type' => 'percent', 'value' => 10, 'scope' => 'all', 'is_active' => true]);

        $this->sales($users['ogrenci'], $users['egitmen'], $online, $workshop, $package, $plan);

        $this->call(DemoCatalogSeeder::class);
        $this->call(DemoInstructorSeeder::class);
    }

    /** @return array<string, User> */
    private function users(): array
    {
        $make = function (string $name, string $email, string $role) {
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'phone' => '0533 000 00 00',
            ]);
            $user->syncRoles([$role]);

            return $user;
        };

        return [
            'yonetici' => $make('Demo Yönetici', 'yonetici@demo.test', 'yonetici'),
            'egitmen' => $make('Ece Demir', 'egitmen@demo.test', 'egitmen'),
            'asistan' => $make('Demo Asistan', 'asistan@demo.test', 'asistan'),
            'ogrenci' => $make('Ayşe Yılmaz', 'ogrenci@demo.test', 'ogrenci'),
        ];
    }

    private function onlineCourse(Category $category, User $instructor): Course
    {
        $course = Course::firstOrCreate(['slug' => 'demo-online-kurs'], [
            'type' => CourseType::Online,
            'title' => 'Demo Online Kurs',
            'summary' => 'Yerel geliştirme için örnek online kurs.',
            'description' => '<p>Bu kurs yalnızca demo verisidir.</p>',
            'category_id' => $category->id,
            'instructor_id' => $instructor->id,
            'price' => 2500_00,
            'cover_path' => 'seed/kurs-online.jpg',
            'status' => CourseStatus::Published,
            'is_featured' => true,
            'in_subscription' => true,
            'published_at' => now()->subMonth(),
        ]);

        if ($course->lessons()->count() === 0) {
            foreach (['Başlarken', 'Temel kavramlar'] as $i => $title) {
                $section = CourseSection::create(['course_id' => $course->id, 'title' => $title, 'sort_order' => $i]);
                foreach ([1, 2] as $j) {
                    Lesson::create([
                        'course_id' => $course->id, 'section_id' => $section->id,
                        'title' => "{$title} — ders {$j}", 'type' => 'video', 'video_provider' => 'youtube',
                        'video_ref' => 'dQw4w9WgXcQ', 'duration_seconds' => 600,
                        'is_preview' => $i === 0 && $j === 1, 'sort_order' => $i * 10 + $j,
                    ]);
                }
            }

            $quiz = Quiz::create(['course_id' => $course->id, 'title' => 'Bölüm sonu sınavı', 'pass_score' => 70]);
            foreach (['İlk soru?', 'İkinci soru?'] as $i => $body) {
                $question = $quiz->questions()->create(['body' => $body, 'sort_order' => $i]);
                $question->options()->createMany([
                    ['body' => 'Doğru cevap', 'is_correct' => true],
                    ['body' => 'Yanlış cevap', 'is_correct' => false],
                ]);
            }
        }

        return $course;
    }

    private function workshop(Category $category, User $instructor): Course
    {
        $course = Course::firstOrCreate(['slug' => 'demo-atolye'], [
            'type' => CourseType::InPerson,
            'title' => 'Demo Atölye',
            'summary' => 'Yerel geliştirme için örnek yüz yüze atölye.',
            'description' => '<p>Bu atölye yalnızca demo verisidir.</p>',
            'category_id' => $category->id,
            'instructor_id' => $instructor->id,
            'price' => 1800_00,
            'cover_path' => 'seed/atolye.jpg',
            'location' => 'Lefkoşa',
            'status' => CourseStatus::Published,
            'published_at' => now()->subWeeks(2),
        ]);

        if ($course->sessions()->count() === 0) {
            foreach ([[14, 10], [35, 2]] as [$days, $capacity]) {
                $start = now()->addDays($days)->setTime(10, 0);
                CourseSession::create([
                    'course_id' => $course->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(6),
                    'venue' => 'Lefkoşa — [Mekân]', 'capacity' => $capacity,
                ]);
            }
        }

        return $course;
    }

    private function consulting(User $instructor): ConsultingPackage
    {
        foreach (range(1, 5) as $weekday) {
            AvailabilityRule::firstOrCreate(
                ['instructor_id' => $instructor->id, 'weekday' => $weekday],
                ['start_time' => '10:00', 'end_time' => '17:00', 'slot_minutes' => 60]
            );
        }

        return ConsultingPackage::firstOrCreate(['slug' => 'demo-danismanlik-3'], [
            'title' => '3 görüşmelik danışmanlık', 'description' => 'Demo paket.',
            'sessions_count' => 3, 'duration_minutes' => 60, 'price' => 4500_00, 'validity_days' => 180,
        ]);
    }

    private function plans(Course $course): SubscriptionPlan
    {
        $monthly = SubscriptionPlan::firstOrCreate(['slug' => 'aylik'], ['name' => 'Aylık plan', 'period' => 'monthly', 'price' => 600_00, 'includes_all_courses' => false, 'sort_order' => 1]);
        $monthly->courses()->syncWithoutDetaching([$course->id]);
        SubscriptionPlan::firstOrCreate(['slug' => 'yillik'], ['name' => 'Yıllık plan', 'period' => 'yearly', 'price' => 6000_00, 'includes_all_courses' => true, 'sort_order' => 2]);

        return $monthly;
    }

    private function sales(User $student, User $instructor, Course $online, Course $workshop, ConsultingPackage $package, SubscriptionPlan $plan): void
    {
        if (Order::where('user_id', $student->id)->exists()) {
            return;
        }

        // 1) Ödenmiş online kurs siparişi + erişim + ilerleme + sertifika + yorum
        $paid = $this->order($student, 'MP-1001', OrderStatus::Paid, PaymentMethod::Card, $online, 'course', $online->price, now()->subDays(20));
        Payment::create(['order_id' => $paid->id, 'provider' => 'fake', 'provider_reference' => 'DEMO-1001', 'status' => PaymentStatus::Succeeded, 'amount' => $paid->total, 'paid_at' => now()->subDays(20)]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $online->id, 'source' => EnrollmentSource::Purchase, 'order_item_id' => $paid->items->first()->id, 'starts_at' => now()->subDays(20)]);
        foreach ($online->lessons()->orderBy('sort_order')->take(2)->get() as $lesson) {
            LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $lesson->id, 'completed_at' => now()->subDays(10)]);
        }
        Certificate::create(['user_id' => $student->id, 'course_id' => $online->id, 'number' => 'MP-2026-000001', 'verification_code' => 'DEMO1234ABCD', 'issued_at' => now()->subDays(2)]);
        Review::create(['user_id' => $student->id, 'course_id' => $online->id, 'rating' => 5, 'body' => 'Çok faydalı bir kurstu.', 'status' => ReviewStatus::Approved]);

        // 2) Havale bekleyen atölye siparişi
        $session = $workshop->sessions()->orderBy('starts_at')->first();
        $pending = $this->order($student, 'MP-1002', OrderStatus::Pending, PaymentMethod::BankTransfer, $session, 'course_session', $session->effectivePrice(), null, now()->addDays(3));
        $pending->bankTransfers()->create(['note' => 'Dekont yüklendi (demo)']);

        // 3) Ödenmiş atölye (ikinci oturum) → bilet
        $second = $workshop->sessions()->orderByDesc('starts_at')->first();
        $ticketOrder = $this->order($student, 'MP-1003', OrderStatus::Paid, PaymentMethod::Card, $second, 'course_session', $second->effectivePrice(), now()->subDays(3));
        Ticket::create(['user_id' => $student->id, 'course_session_id' => $second->id, 'order_item_id' => $ticketOrder->items->first()->id, 'code' => 'DEMO-TICKET-0001']);

        // 4) Ödenmiş danışmanlık → kredi + randevu
        $consultOrder = $this->order($student, 'MP-1004', OrderStatus::Paid, PaymentMethod::Card, $package, 'consulting_package', $package->price, now()->subDays(5));
        $credit = ConsultingCredit::create(['user_id' => $student->id, 'consulting_package_id' => $package->id, 'order_item_id' => $consultOrder->items->first()->id, 'total' => 3, 'remaining' => 2, 'expires_at' => now()->addDays(175)]);
        $start = now()->addDays(4)->setTime(11, 0);
        Appointment::create(['user_id' => $student->id, 'instructor_id' => $instructor->id, 'consulting_credit_id' => $credit->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => AppointmentStatus::Scheduled, 'meeting_provider' => 'manual', 'meeting_url' => 'https://example.com/gorusme']);

        // 5) Başarısız ödeme + aktif abonelik
        $this->order($student, 'MP-1005', OrderStatus::Failed, PaymentMethod::Card, $online, 'course', $online->price, null);
        $subOrder = $this->order($student, 'MP-1006', OrderStatus::Paid, PaymentMethod::Card, $plan, 'subscription_plan', $plan->price, now()->subDays(10));
        Subscription::create(['user_id' => $student->id, 'subscription_plan_id' => $plan->id, 'order_id' => $subOrder->id, 'starts_at' => now()->subDays(10), 'ends_at' => now()->addDays(20)]);
    }

    private function order(User $user, string $number, OrderStatus $status, PaymentMethod $method, object $item, string $alias, int $price, $paidAt = null, $expires = null): Order
    {
        $order = Order::create([
            'number' => $number, 'user_id' => $user->id, 'status' => $status, 'subtotal' => $price, 'total' => $price,
            'payment_method' => $method, 'paid_at' => $paidAt, 'expires_at' => $expires,
            'billing' => ['name' => $user->name, 'email' => $user->email],
        ]);
        $order->items()->create([
            'purchasable_type' => $alias, 'purchasable_id' => $item->id,
            'title' => $item instanceof CourseSession ? $item->course->title.' — '.$item->starts_at->format('d.m.Y') : ($item->title ?? $item->name), 'unit_price' => $price, 'total' => $price,
        ]);

        return $order->load('items');
    }
}
