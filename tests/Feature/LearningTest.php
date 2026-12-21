<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Learning\CourseAccess;
use App\Services\Video\BunnyStreamProvider;
use App\Services\Video\VideoManager;
use App\Services\Video\VimeoProvider;
use App\Services\Video\YoutubeProvider;
use Database\Seeders\ProductionSeeder;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->user = User::factory()->create()->assignRole('ogrenci');
    $this->course = Course::factory()->create();
    $this->lessons = collect([1, 2, 3])->map(fn ($i) => Lesson::factory()->create(['course_id' => $this->course->id, 'sort_order' => $i, 'is_preview' => $i === 1]));
});

function enroll(User $user, Course $course, array $over = []): Enrollment
{
    return Enrollment::create($over + ['user_id' => $user->id, 'course_id' => $course->id, 'source' => 'purchase', 'status' => 'active']);
}

it('erişim: satın alan görür; sahip olmayan 403; süresi dolan ve iptal edilen göremez', function () {
    $this->actingAs($this->user)->get('/panel/egitimlerim/'.$this->course->slug.'/izle')->assertForbidden();

    $enrollment = enroll($this->user, $this->course);
    $this->get('/panel/egitimlerim/'.$this->course->slug.'/izle')->assertOk()->assertSee($this->lessons[0]->title);

    $enrollment->update(['ends_at' => now()->subDay()]);
    $this->get('/panel/egitimlerim/'.$this->course->slug.'/izle')->assertForbidden();

    $enrollment->update(['ends_at' => null, 'status' => 'revoked']);
    $this->get('/panel/egitimlerim/'.$this->course->slug.'/izle')->assertForbidden();
});

it('abonelik: tüm kursları kapsayan ve seçili kurslu plan; biten abonelik erişim vermez', function () {
    $access = app(CourseAccess::class);
    $all = SubscriptionPlan::factory()->create(['includes_all_courses' => true]);
    $some = SubscriptionPlan::factory()->create(['includes_all_courses' => false]);
    $other = Course::factory()->create();
    $some->courses()->attach($this->course);

    expect($access->canAccess($this->user, $this->course))->toBeFalse();

    $sub = Subscription::create(['user_id' => $this->user->id, 'subscription_plan_id' => $some->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
    expect($access->canAccess($this->user, $this->course))->toBeTrue()->and($access->canAccess($this->user, $other))->toBeFalse();

    $sub->update(['subscription_plan_id' => $all->id]);
    expect($access->canAccess($this->user, $other))->toBeTrue();

    $sub->update(['ends_at' => now()->subMinute()]);
    expect($access->canAccess($this->user, $this->course))->toBeFalse();

    $sub->update(['ends_at' => now()->addMonth()]);
    config(['morfik.features.membership_page' => false]);
    expect($access->canAccess($this->user, $this->course))->toBeFalse();
});

it('eğitimlerim erişilebilen kursları ilerlemeyle listeler', function () {
    enroll($this->user, $this->course);
    LessonProgress::create(['user_id' => $this->user->id, 'lesson_id' => $this->lessons[0]->id, 'completed_at' => now()]);

    $this->actingAs($this->user)->get('/panel/egitimlerim')->assertOk()->assertSee($this->course->title)->assertSee('1 / 3 ders');
    $this->get('/panel/egitimlerim')->assertDontSee(Course::factory()->create()->title);
});

it('oynatıcı ilk bitmemiş dersi açar, ?ders ile seçim yapılır', function () {
    enroll($this->user, $this->course);
    LessonProgress::create(['user_id' => $this->user->id, 'lesson_id' => $this->lessons[0]->id, 'completed_at' => now()]);

    $this->actingAs($this->user)->get('/panel/egitimlerim/'.$this->course->slug.'/izle')
        ->assertSee('<h2 class="mt-4 text-xl">'.e($this->lessons[1]->title).'</h2>', false);
    $this->get('/panel/egitimlerim/'.$this->course->slug.'/izle?ders='.$this->lessons[2]->id)
        ->assertSee('<h2 class="mt-4 text-xl">'.e($this->lessons[2]->title).'</h2>', false)->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
});

it('ders tamamlama ilerlemeyi yazar; tüm dersler bitince erişim kaydı tamamlanır; başkasının kursunda 403', function () {
    $enrollment = enroll($this->user, $this->course);
    $this->actingAs($this->user);

    foreach ($this->lessons as $i => $lesson) {
        $this->postJson('/panel/dersler/'.$lesson->id.'/tamamla')->assertOk()->assertJsonPath('done', $i + 1);
    }
    expect($enrollment->fresh()->completed_at)->not->toBeNull();

    $stranger = User::factory()->create();
    $this->actingAs($stranger)->postJson('/panel/dersler/'.$this->lessons[0]->id.'/tamamla')->assertForbidden();
});

it('sınav: yanlış cevap geçmez ve tamamlamayı engeller; doğru cevap geçer ve kursu tamamlar', function () {
    $enrollment = enroll($this->user, $this->course);
    $quiz = Quiz::create(['course_id' => $this->course->id, 'title' => 'Final', 'pass_score' => 70]);
    foreach (['Soru 1', 'Soru 2'] as $i => $body) {
        $q = $quiz->questions()->create(['body' => $body, 'sort_order' => $i]);
        $q->options()->createMany([['body' => 'Doğru', 'is_correct' => true], ['body' => 'Yanlış', 'is_correct' => false]]);
    }
    $quiz->load('questions.options');
    $this->actingAs($this->user);
    foreach ($this->lessons as $lesson) {
        $this->postJson('/panel/dersler/'.$lesson->id.'/tamamla');
    }
    expect($enrollment->fresh()->completed_at)->toBeNull(); // sınav geçilmedi

    $wrong = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => $q->options->firstWhere('is_correct', false)->id])->all();
    $this->post('/panel/sinavlar/'.$quiz->id, ['answers' => $wrong])->assertSessionHas('quiz_failed');
    $this->post('/panel/sinavlar/'.$quiz->id, [])->assertSessionHas('quiz_failed'); // cevapsız = yanlış
    expect($enrollment->fresh()->completed_at)->toBeNull();

    $right = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => $q->options->firstWhere('is_correct', true)->id])->all();
    $this->post('/panel/sinavlar/'.$quiz->id, ['answers' => $right])->assertSessionHas('status');
    expect($enrollment->fresh()->completed_at)->not->toBeNull()->and($quiz->attempts()->count())->toBe(3)->and($quiz->attempts()->where('passed', true)->first()->score)->toBe(100);

    // yarım doğru: %50 < %70
    $half = [$quiz->questions[0]->id => $quiz->questions[0]->options->firstWhere('is_correct', true)->id, $quiz->questions[1]->id => $quiz->questions[1]->options->firstWhere('is_correct', false)->id];
    $this->post('/panel/sinavlar/'.$quiz->id, ['answers' => $half])->assertSessionHas('quiz_failed');
    expect($quiz->attempts()->latest('id')->first()->score)->toBe(50);
});

it('konum kaydı sınırlı ve yetkili', function () {
    enroll($this->user, $this->course);
    $this->actingAs($this->user)->postJson('/panel/dersler/'.$this->lessons[0]->id.'/konum', ['seconds' => 95])->assertOk();

    expect(LessonProgress::first()->position_seconds)->toBe(95);
    $this->get('/panel/egitimlerim/'.$this->course->slug.'/izle?ders='.$this->lessons[0]->id)->assertOk();
});

it('önizleme dersi herkese açık, diğer dersler değil', function () {
    $this->get('/egitimler/'.$this->course->slug.'/onizleme/'.$this->lessons[0]->id)->assertOk()->assertSee($this->lessons[0]->title);
    $this->get('/egitimler/'.$this->course->slug.'/onizleme/'.$this->lessons[1]->id)->assertNotFound();
});

it('video sağlayıcıları doğru gömme adresi üretir', function () {
    $lesson = new Lesson(['video_provider' => 'youtube', 'video_ref' => 'https://youtu.be/dQw4w9WgXcQ']);
    expect((new YoutubeProvider)->embedUrl($lesson))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0')
        ->and((new YoutubeProvider)->embedUrl(new Lesson(['video_ref' => 'kötü<script>'])))->toBeNull();

    expect((new VimeoProvider)->embedUrl(new Lesson(['video_ref' => '123456789'])))->toBe('https://player.vimeo.com/video/123456789?dnt=1')
        ->and((new VimeoProvider)->embedUrl(new Lesson(['video_ref' => '123456789/abc123'])))->toBe('https://player.vimeo.com/video/123456789?h=abc123&dnt=1')
        ->and((new VimeoProvider)->embedUrl(new Lesson(['video_ref' => 'x y'])))->toBeNull();

    config(['morfik.video.bunny.library_id' => '555', 'morfik.video.bunny.token_key' => 'gizli']);
    $this->travelTo(now()->startOfSecond());
    $url = (new BunnyStreamProvider)->embedUrl(new Lesson(['video_ref' => 'abc-guid']));
    $expires = time() + 3600;
    expect($url)->toContain('/embed/555/abc-guid')->toContain('token='.hash('sha256', 'gizli'.'abc-guid'.$expires))->toContain('expires='.$expires);

    config(['morfik.video.driver' => 'vimeo']);
    expect(app(VideoManager::class)->embedUrl(new Lesson(['video_ref' => '42'])))->toBe('https://player.vimeo.com/video/42?dnt=1'); // sağlayıcısız ders varsayılana düşer
});

it('siparişlerim kullanıcının siparişlerini gösterir', function () {
    $mine = App\Models\Order::factory()->create(['user_id' => $this->user->id]);
    $other = App\Models\Order::factory()->create();

    $this->actingAs($this->user)->get('/panel/siparislerim')->assertOk()->assertSee($mine->number)->assertDontSee($other->number);
});
