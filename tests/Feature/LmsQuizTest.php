<?php

use App\Enums\QuestionType;
use App\Enums\QuizAttemptStatus;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\Learning\QuizGrader;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-24 10:00:00'));
    $this->seed(DatabaseSeeder::class);

    // routes/lms/panel-quizzes.php web.php'ye eklenene kadar testte yüklenir
    if (! Route::has('panel.quizzes.show')) {
        Route::middleware(['web', 'auth', 'verified'])->prefix('panel')->group(base_path('routes/lms/panel-quizzes.php'));
        Route::getRoutes()->refreshNameLookups();
    }

    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->teacher = User::where('email', 'egitmen@demo.test')->first();
    $this->assistant = User::where('email', 'asistan@demo.test')->first();
    $this->course = Course::where('slug', 'demo-online-kurs')->first();
    $this->student = User::factory()->create()->assignRole('ogrenci');
    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'source' => 'manual', 'starts_at' => now()]);
});

/**
 * @param  list<array{0: string, 1: int, 2: array<array{0: string, 1: bool}>}>  $questions  [tip, puan, [[metin, doğru], ...]]
 */
function lmsQuiz(Course $course, array $settings, array $questions): Quiz
{
    $quiz = Quiz::create($settings + ['course_id' => $course->id, 'title' => 'Test sınavı', 'pass_score' => 70]);
    foreach ($questions as $i => [$type, $points, $options]) {
        $q = $quiz->questions()->create(['type' => $type, 'body' => 'Soru '.($i + 1), 'points' => $points, 'sort_order' => $i + 1, 'explanation' => 'Açıklama '.($i + 1)]);
        foreach ($options as $j => [$body, $ok]) {
            $q->options()->create(['body' => $body, 'is_correct' => $ok, 'sort_order' => $j]);
        }
    }

    return $quiz->fresh();
}

/** Öğrenci olarak denemeyi başlatır, verilen cevapları gönderir, denemeyi döndürür. */
function lmsTake($test, Quiz $quiz, callable $answers): QuizAttempt
{
    $test->post(route('panel.quizzes.start', $quiz))->assertRedirect();
    $attempt = QuizAttempt::where('quiz_id', $quiz->id)->latest('id')->first();
    $test->post(route('panel.quizzes.submit', $attempt), ['answers' => $answers($quiz->sortedQuestions())])->assertRedirect(route('panel.quizzes.result', $attempt));

    return $attempt->fresh();
}

function lmsCorrect($questions): array
{
    return $questions->mapWithKeys(fn ($q) => [$q->id => match ($q->type) {
        QuestionType::Multiple => $q->options->where('is_correct', true)->pluck('id')->all(),
        QuestionType::Open => 'Cevabım',
        default => $q->options->firstWhere('is_correct', true)->id,
    }])->all();
}

it('her soru tipini puanlar: tek, çoklu (hep ya da hiç), doğru-yanlış; puanlar toplanır, yüzde = kazanılan / toplam', function () {
    $quiz = lmsQuiz($this->course, ['pass_score' => 50], [
        ['single', 2, [['A', true], ['B', false]]],
        ['multiple', 3, [['A', true], ['B', true], ['C', false]]],
        ['true_false', 1, [['Doğru', false], ['Yanlış', true]]],
    ]);
    $this->actingAs($this->student);

    expect(lmsTake($this, $quiz, fn ($qs) => lmsCorrect($qs)))->score->toBe(100)->points_earned->toBe(6)->points_total->toBe(6)->passed->toBeTrue();

    // çoklu sorunun yalnız bir doğrusu seçildi → 0; tek ve D/Y doğru → 3/6
    $attempt = lmsTake($this, $quiz, function ($qs) {
        $a = lmsCorrect($qs);
        $a[$qs[1]->id] = [$qs[1]->options[0]->id];

        return $a;
    });
    expect($attempt->score)->toBe(50)->and($attempt->points_earned)->toBe(3)->and($attempt->passed)->toBeTrue()
        ->and($attempt->status)->toBe(QuizAttemptStatus::Graded);

    // fazladan yanlış seçenek de çoklu soruyu bozar; geçersiz seçenek id'si yok sayılır
    $attempt = lmsTake($this, $quiz, function ($qs) {
        $a = lmsCorrect($qs);
        $a[$qs[1]->id] = $qs[1]->options->pluck('id')->all();
        $a[$qs[0]->id] = 999999;

        return $a;
    });
    expect($attempt->points_earned)->toBe(1)->and($attempt->score)->toBe(16)->and($attempt->passed)->toBeFalse();

    $this->get(route('panel.quizzes.result', $attempt))->assertOk()->assertSee('Açıklama 1')->assertSee('doğru cevap');
    $this->get(route('panel.quizzes.show', $quiz))->assertOk()->assertSee('Yeniden dene')->assertSee('En iyi: %100');

    // çoklu soru onay kutusuyla çizilir; "gösterme" politikasında doğru cevap ve açıklama gizlenir
    $quiz->update(['show_answers' => 'never']);
    $this->post(route('panel.quizzes.start', $quiz));
    $open = QuizAttempt::where('quiz_id', $quiz->id)->latest('id')->first();
    $this->get(route('panel.quizzes.take', $open))->assertOk()->assertSee('name="answers['.$quiz->sortedQuestions()[1]->id.'][]"', false);
    $this->post(route('panel.quizzes.submit', $open), ['answers' => []]);
    $this->get(route('panel.quizzes.result', $open))->assertOk()->assertDontSee('Açıklama 1')->assertDontSee('doğru cevap');
});

it('deneme hakkı: açık deneme yeniden açılır, hak bitince yeni deneme başlamaz', function () {
    $quiz = lmsQuiz($this->course, ['max_attempts' => 2], [['single', 1, [['A', true], ['B', false]]]]);
    $this->actingAs($this->student);

    $this->post(route('panel.quizzes.start', $quiz));
    $this->post(route('panel.quizzes.start', $quiz)); // aynı açık deneme
    expect(QuizAttempt::where('quiz_id', $quiz->id)->count())->toBe(1);

    $first = QuizAttempt::where('quiz_id', $quiz->id)->first();
    $this->get(route('panel.quizzes.take', $first))->assertOk()->assertSee('Soru 1');
    $this->post(route('panel.quizzes.submit', $first), ['answers' => []]);
    lmsTake($this, $quiz, fn ($qs) => []);

    $this->get(route('panel.quizzes.show', $quiz))->assertOk()->assertSee('Deneme hakkınız kalmadı.');
    $this->post(route('panel.quizzes.start', $quiz))->assertSessionHasErrors('quiz');
    expect(QuizAttempt::where('quiz_id', $quiz->id)->count())->toBe(2);

    // eski tek adımlı gönderim de hak kuralına uyar
    $this->post('/panel/sinavlar/'.$quiz->id, ['answers' => []])->assertSessionHasErrors('quiz');
});

it('süre sunucuda uygulanır: süre + pay geçince cevaplar sayılmaz, deneme kapanır', function () {
    $quiz = lmsQuiz($this->course, ['time_limit_minutes' => 10], [['single', 1, [['A', true], ['B', false]]]]);
    $this->actingAs($this->student);
    $correct = fn () => lmsCorrect($quiz->sortedQuestions());

    // payın içinde gönderilen cevap sayılır
    $this->post(route('panel.quizzes.start', $quiz));
    $a1 = QuizAttempt::where('quiz_id', $quiz->id)->latest('id')->first();
    expect($a1->expires_at->equalTo(now()->addMinutes(10)))->toBeTrue();
    $this->get(route('panel.quizzes.take', $a1))->assertOk()->assertSee('role="timer"', false);
    $this->travel(10 * 60 + 20)->seconds();
    $this->post(route('panel.quizzes.submit', $a1), ['answers' => $correct()]);
    expect($a1->fresh()->score)->toBe(100);

    // süre geçti → 0
    $this->post(route('panel.quizzes.start', $quiz));
    $a2 = QuizAttempt::where('quiz_id', $quiz->id)->latest('id')->first();
    $this->travel(11)->minutes();
    $this->post(route('panel.quizzes.submit', $a2), ['answers' => $correct()]);
    expect($a2->fresh())->score->toBe(0)->passed->toBeFalse()->status->toBe(QuizAttemptStatus::Graded);

    // gönderilmeden süresi geçen deneme, sayfaya dönülünce kapanır ve sonuca yönlenir
    $this->post(route('panel.quizzes.start', $quiz));
    $a3 = QuizAttempt::where('quiz_id', $quiz->id)->latest('id')->first();
    $this->travel(15)->minutes();
    $this->get(route('panel.quizzes.take', $a3))->assertRedirect(route('panel.quizzes.result', $a3));
    expect($a3->fresh()->isOpen())->toBeFalse();
});

it('karıştırma denemeye sabit sıra yazar ve cevaplar id ile doğru eşleşir', function () {
    $quiz = lmsQuiz($this->course, ['shuffle_questions' => true, 'shuffle_options' => true],
        collect(range(1, 8))->map(fn ($i) => ['single', 1, [['Y'.$i.'a', false], ['D'.$i, true], ['Y'.$i.'b', false], ['Y'.$i.'c', false]]])->all());
    $this->actingAs($this->student);

    $this->post(route('panel.quizzes.start', $quiz));
    $attempt = QuizAttempt::where('quiz_id', $quiz->id)->first();
    $ids = $quiz->questions()->pluck('id')->sort()->values()->all();
    expect(collect($attempt->layout['questions'])->sort()->values()->all())->toBe($ids);

    $ordered = app(QuizGrader::class)->orderedQuestions($quiz, $attempt);
    expect($ordered->pluck('id')->all())->toBe(array_map('intval', $attempt->layout['questions']));

    // sayfa denemenin sırasıyla çizilir (yenilemede değişmez)
    $html = $this->get(route('panel.quizzes.take', $attempt))->assertOk()->getContent();
    $positions = $ordered->map(fn ($q) => strpos($html, 'name="answers['.$q->id.']"'))->all();
    expect($positions)->toBe(collect($positions)->sort()->values()->all());
    $again = $this->get(route('panel.quizzes.take', $attempt))->getContent();
    $againPositions = $ordered->map(fn ($q) => strpos($again, 'name="answers['.$q->id.']"'))->all();
    expect($againPositions)->toBe(collect($againPositions)->sort()->values()->all());

    $this->post(route('panel.quizzes.submit', $attempt), ['answers' => lmsCorrect($quiz->sortedQuestions())]);
    expect($attempt->fresh()->score)->toBe(100);
});

it('açık uçlu soru: bekliyor → eğitmen puanlar → geçer; yeniden puanlama durumu günceller', function () {
    $quiz = lmsQuiz($this->course, ['pass_score' => 70], [
        ['single', 1, [['A', true], ['B', false]]],
        ['open', 3, []],
    ]);
    $this->actingAs($this->student);
    $this->post(route('panel.quizzes.start', $quiz));
    $attempt = QuizAttempt::where('quiz_id', $quiz->id)->first();
    $this->get(route('panel.quizzes.take', $attempt))->assertOk()->assertSee('<textarea name="answers['.$quiz->sortedQuestions()[1]->id.']"', false);
    $this->post(route('panel.quizzes.submit', $attempt), ['answers' => lmsCorrect($quiz->sortedQuestions())]);
    $attempt->refresh();

    expect($attempt->status)->toBe(QuizAttemptStatus::PendingReview)->and($attempt->passed)->toBeFalse()->and($attempt->score)->toBe(25);
    $this->get(route('panel.quizzes.result', $attempt))->assertSee('Değerlendirme bekleniyor');

    $open = $attempt->answerRows()->whereNull('points_awarded')->first();
    expect($open->text_answer)->toBe('Cevabım');

    $this->actingAs($this->teacher);
    $this->get(route('admin.quizzes.index', ['durum' => 'bekleyen']))->assertOk()->assertSee('Test sınavı');
    $this->get(route('admin.quizzes.attempts.show', $attempt))->assertOk()->assertSee('Cevabım');
    $this->put(route('admin.quizzes.attempts.grade', $attempt), ['points' => [$open->id => 3], 'feedback' => [$open->id => 'Güzel'], 'overall' => 'Aferin'])->assertSessionHas('status');

    $attempt->refresh();
    expect($attempt)->status->toBe(QuizAttemptStatus::Graded)->score->toBe(100)->passed->toBeTrue()->graded_by->toBe($this->teacher->id)->feedback->toBe('Aferin');

    // puan düşürülünce geçme durumu da düşer; puan sorunun puanını aşamaz
    $this->put(route('admin.quizzes.attempts.grade', $attempt), ['points' => [$open->id => 1]]);
    expect($attempt->fresh())->score->toBe(50)->passed->toBeFalse();
    $this->put(route('admin.quizzes.attempts.grade', $attempt), ['points' => [$open->id => 50]]);
    expect($open->fresh()->points_awarded)->toBe(3);

    // asistan da puanlayabilir
    $this->actingAs($this->assistant)->put(route('admin.quizzes.attempts.grade', $attempt), ['points' => [$open->id => 2]])->assertSessionHas('status');
    expect($attempt->fresh()->score)->toBe(75);

    $this->actingAs($this->student)->get(route('panel.quizzes.result', $attempt))->assertSee('%75')->assertSee('Güzel');
});

it('eğitmen başka eğitmenin sınavına erişemez; asistan görür ama düzenleyemez; öğrenci yönetime giremez', function () {
    $other = User::factory()->create()->assignRole('egitmen');
    $otherCourse = Course::factory()->create(['instructor_id' => $other->id, 'title' => 'Başkasının Kursu']);
    $foreign = lmsQuiz($otherCourse, ['title' => 'Yabancı sınav'], [['single', 1, [['A', true], ['B', false]]]]);
    $mine = lmsQuiz($this->course, ['title' => 'Benim sınavım'], [['single', 1, [['A', true], ['B', false]]]]);
    $q = $foreign->questions()->first();

    $this->actingAs($this->teacher);
    $this->get(route('admin.quizzes.index'))->assertOk()->assertSee('Benim sınavım')->assertDontSee('Yabancı sınav');
    $this->get(route('admin.quizzes.edit', $foreign))->assertForbidden();
    $this->get(route('admin.quizzes.attempts', $foreign))->assertForbidden();
    $this->put(route('admin.quizzes.update', $foreign), ['title' => 'X', 'pass_score' => 50])->assertForbidden();
    $this->delete(route('admin.quizzes.questions.destroy', [$foreign, $q]))->assertForbidden();
    $this->post(route('admin.quizzes.store'), ['course_id' => $otherCourse->id, 'title' => 'Sızma', 'pass_score' => 50])->assertForbidden();
    $this->post(route('admin.quizzes.questions.copy', $mine), ['source_quiz_id' => $foreign->id, 'question_ids' => [$q->id]])->assertForbidden();
    $this->delete(route('admin.quizzes.questions.destroy', [$mine, $q]))->assertNotFound(); // soru başka sınavın

    $this->actingAs($this->assistant);
    $this->get(route('admin.quizzes.index'))->assertOk()->assertSee('Yabancı sınav');
    $this->get(route('admin.quizzes.attempts', $foreign))->assertOk();
    $this->get(route('admin.quizzes.edit', $foreign))->assertForbidden();

    $this->actingAs($this->student)->get(route('admin.quizzes.index'))->assertForbidden();

    // kayıtlı olmayan öğrenci sınavı açamaz, başkasının denemesini göremez
    $outsider = User::factory()->create()->assignRole('ogrenci');
    $this->actingAs($outsider)->get(route('panel.quizzes.show', $mine))->assertForbidden();
    $this->actingAs($this->student);
    $attempt = lmsTake($this, $mine, fn ($qs) => []);
    $this->actingAs($outsider)->get(route('panel.quizzes.result', $attempt))->assertNotFound();
});

it('genel sınav listesi: kurs, soru, deneme, ortalama sütunları ve arama', function () {
    $quiz = lmsQuiz($this->course, ['title' => 'Ara Sınav Alfa'], [['single', 1, [['A', true], ['B', false]]]]);
    $this->actingAs($this->student);
    lmsTake($this, $quiz, fn ($qs) => lmsCorrect($qs));
    lmsTake($this, $quiz, fn ($qs) => []);

    $this->actingAs($this->admin);
    $this->get('/yonetim/sinavlar')->assertOk()->assertSee('Ara Sınav Alfa')->assertSee('Bölüm sonu sınavı')->assertSee($this->course->title)->assertSee('%50');
    $this->get('/yonetim/sinavlar?q=Alfa')->assertSee('Ara Sınav Alfa')->assertDontSee('Bölüm sonu sınavı');
    $this->get('/yonetim')->assertSee('/yonetim/sinavlar', false);

    // genel listeden oluşturma düzenleyiciye götürür
    $this->post(route('admin.quizzes.store'), ['course_id' => $this->course->id, 'title' => 'Yeni Final', 'pass_score' => 60])
        ->assertRedirect(route('admin.quizzes.edit', Quiz::where('title', 'Yeni Final')->first()));
});

it('düzenleyici: soru tipleri eklenir, düzenlemede seçenek id korunur, sürükle-bırak sırası kaydedilir, ayarlar kaydedilir', function () {
    $quiz = lmsQuiz($this->course, [], []);
    $this->actingAs($this->teacher);
    $this->get(route('admin.quizzes.edit', $quiz))->assertOk()->assertSee('Soru ekle');
    $this->get(route('admin.curriculum.quiz.index', $this->course))->assertOk()->assertSee('Test sınavı');

    $this->post(route('admin.quizzes.questions.store', $quiz), ['type' => 'multiple', 'body' => 'Çoklu?', 'points' => 2, 'options' => ['A', 'B', 'C'], 'correct' => [0, 2]])->assertSessionHasNoErrors();
    $this->post(route('admin.quizzes.questions.store', $quiz), ['type' => 'true_false', 'body' => 'D/Y?', 'correct' => 1])->assertSessionHasNoErrors();
    $this->post(route('admin.quizzes.questions.store', $quiz), ['type' => 'open', 'body' => 'Açık?', 'points' => 5, 'explanation' => 'Örnek cevap'])->assertSessionHasNoErrors();
    $this->post(route('admin.quizzes.questions.store', $quiz), ['type' => 'multiple', 'body' => 'Hatalı', 'options' => ['A', 'B'], 'correct' => []])->assertSessionHasErrors('options');

    [$multi, $tf, $open] = $quiz->sortedQuestions()->all();
    expect($multi->options->where('is_correct', true)->pluck('body')->all())->toBe(['A', 'C'])
        ->and($tf->options->pluck('body')->all())->toBe(['Doğru', 'Yanlış'])->and($tf->options[1]->is_correct)->toBeTrue()
        ->and($open->options)->toHaveCount(0)->and($open->points)->toBe(5);

    // düzenle: B'yi güncelle, C'yi kaldır, D ekle; mevcut A/B id'leri korunur
    [$a, $b] = [$multi->options[0]->id, $multi->options[1]->id];
    $this->put(route('admin.quizzes.questions.update', [$quiz, $multi]), ['type' => 'multiple', 'body' => 'Çoklu 2?', 'points' => 3, 'options' => ['A', 'B2', 'D'], 'option_ids' => [$a, $b, ''], 'correct' => [1, 2]])->assertSessionHasNoErrors();
    $multi->refresh();
    expect($multi->body)->toBe('Çoklu 2?')->and($multi->options()->orderBy('sort_order')->pluck('id')->take(2)->all())->toBe([$a, $b])
        ->and($multi->options()->orderBy('sort_order')->pluck('body')->all())->toBe(['A', 'B2', 'D'])
        ->and($multi->options()->where('is_correct', true)->pluck('body')->all())->toBe(['B2', 'D']);

    // sıralama
    $this->postJson(route('admin.quizzes.questions.reorder', $quiz), ['ids' => [$open->id, $multi->id, $tf->id]])->assertOk()->assertJson(['ok' => true]);
    expect($quiz->sortedQuestions()->pluck('id')->all())->toBe([$open->id, $multi->id, $tf->id]);
    $foreignId = lmsQuiz($this->course, [], [['single', 1, [['A', true], ['B', false]]]])->questions()->value('id');
    $this->postJson(route('admin.quizzes.questions.reorder', $quiz), ['ids' => [$foreignId]])->assertStatus(422);

    // ayarlar
    $this->put(route('admin.quizzes.update', $quiz), ['title' => 'Final', 'pass_score' => 60, 'time_limit_minutes' => '15', 'max_attempts' => '', 'show_answers' => 'never', 'shuffle_questions' => '1', 'shuffle_options' => '0', 'description' => 'Kısa'])->assertSessionHasNoErrors();
    expect($quiz->fresh())->title->toBe('Final')->time_limit_minutes->toBe(15)->max_attempts->toBeNull()
        ->shuffle_questions->toBeTrue()->shuffle_options->toBeFalse()->show_answers->toBe(App\Enums\QuizShowAnswers::Never);
});

it('soru bankası: aynı eğitmenin başka sınavından seçili sorular seçenekleriyle kopyalanır', function () {
    $source = lmsQuiz($this->course, ['title' => 'Kaynak'], [
        ['single', 2, [['A', true], ['B', false]]],
        ['open', 4, []],
        ['true_false', 1, [['Doğru', true], ['Yanlış', false]]],
    ]);
    $target = lmsQuiz($this->course, ['title' => 'Hedef'], [['single', 1, [['X', true], ['Y', false]]]]);
    [$s1, , $s3] = $source->sortedQuestions()->all();

    $this->actingAs($this->teacher);
    $this->get(route('admin.quizzes.edit', ['quiz' => $target, 'kaynak' => $source->id]))->assertOk()->assertSee('Seçilenleri kopyala');
    $this->post(route('admin.quizzes.questions.copy', $target), ['source_quiz_id' => $source->id, 'question_ids' => [$s1->id, $s3->id]])->assertRedirect(route('admin.quizzes.edit', $target));

    $qs = $target->sortedQuestions();
    expect($qs)->toHaveCount(3)->and($qs[1]->body)->toBe($s1->body)->and($qs[1]->points)->toBe(2)
        ->and($qs[1]->options->pluck('body')->all())->toBe(['A', 'B'])->and($qs[1]->options[0]->is_correct)->toBeTrue()
        ->and($qs[2]->type)->toBe(QuestionType::TrueFalse)->and($source->questions()->count())->toBe(3);
});

it('deneme sayfası: soru başına doğru oranı, süre ve cevap anahtarı değişince yeniden puanlama', function () {
    $quiz = lmsQuiz($this->course, [], [['single', 1, [['A', true], ['B', false]]], ['single', 1, [['A', true], ['B', false]]]]);
    $this->actingAs($this->student);
    lmsTake($this, $quiz, fn ($qs) => lmsCorrect($qs));
    $last = lmsTake($this, $quiz, fn ($qs) => [$qs[0]->id => $qs[0]->options[0]->id, $qs[1]->id => $qs[1]->options[1]->id]);

    $stats = app(QuizGrader::class)->questionStats($quiz);
    [$q1, $q2] = $quiz->sortedQuestions()->all();
    expect($stats[$q1->id])->toBe(['answered' => 2, 'correct' => 2, 'rate' => 100])->and($stats[$q2->id]['rate'])->toBe(50);

    $this->actingAs($this->teacher);
    $this->get(route('admin.quizzes.attempts', $quiz))->assertOk()->assertSee('Soru istatistikleri')->assertSee('%100 · 2/2', false)->assertSee($this->student->name);

    // anahtar değişti: q2'nin doğrusu B
    $q2->options[0]->update(['is_correct' => false]);
    $q2->options[1]->update(['is_correct' => true]);
    $this->post(route('admin.quizzes.attempts.regrade-all', $quiz))->assertSessionHas('status');
    expect($last->fresh()->score)->toBe(100);
});

it('dersler bitip sınavlar geçilince sertifika verilir; değerlendirme bekleyen sınav sertifikayı tutar', function () {
    $open = lmsQuiz($this->course, ['title' => 'Açık uçlu final', 'pass_score' => 50], [['open', 2, []]]);
    $this->actingAs($this->student);

    foreach ($this->course->lessons as $lesson) {
        $this->postJson('/panel/dersler/'.$lesson->id.'/tamamla')->assertOk();
    }
    $demo = $this->course->quizzes()->where('title', 'Bölüm sonu sınavı')->first();
    $this->get(route('panel.quizzes.show', $demo))->assertOk()->assertSee('Sınava başla');
    lmsTake($this, $demo, fn ($qs) => lmsCorrect($qs));
    expect(Certificate::where('user_id', $this->student->id)->exists())->toBeFalse(); // açık uçlu final bekliyor

    $attempt = lmsTake($this, $open, fn ($qs) => lmsCorrect($qs));
    expect($attempt->isPending())->toBeTrue()->and(Certificate::where('user_id', $this->student->id)->exists())->toBeFalse();

    $row = $attempt->answerRows()->first();
    $this->actingAs($this->teacher)->put(route('admin.quizzes.attempts.grade', $attempt), ['points' => [$row->id => 2]]);
    expect(Certificate::where('user_id', $this->student->id)->where('course_id', $this->course->id)->exists())->toBeTrue()
        ->and($this->student->enrollments()->where('course_id', $this->course->id)->whereNotNull('completed_at')->exists())->toBeTrue();
});
