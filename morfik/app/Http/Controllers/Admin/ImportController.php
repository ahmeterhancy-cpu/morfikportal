<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ImportType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCommitRequest;
use App\Http\Requests\Admin\ImportUploadRequest;
use App\Models\Quiz;
use App\Services\Imports\ImportFileException;
use App\Services\Imports\ImportResult;
use App\Services\Imports\ImportStore;
use App\Services\Imports\ImportValue;
use App\Services\Imports\TabularFile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Yönetim › İçe aktar: yükle → önizle (yazmaz) → onayla (tek transaction) → sonuç.
 * Ayrıştırılmış dosya private diskte jetonla bekler (ImportStore).
 */
class ImportController extends Controller
{
    public function __construct(private ImportStore $store) {}

    public function index(Request $request)
    {
        $types = array_values(array_filter(ImportType::cases(), fn (ImportType $t) => $t->allows($request->user())));
        abort_if($types === [], 403);

        return view('admin.imports.index', ['types' => $types]);
    }

    public function create(Request $request, ImportType $type)
    {
        $this->allow($request, $type);
        $quizzes = $type === ImportType::QuizQuestions ? $this->quizOptions($request) : [];

        return view('admin.imports.create', [
            'type' => $type,
            'columns' => $type->importer()->columns(),
            'required' => array_merge(...$type->importer()->requiredColumns()),
            'quizzes' => $quizzes,
            'selectedQuiz' => $request->integer('sinav') ?: null,
        ]);
    }

    public function template(Request $request, ImportType $type)
    {
        $this->allow($request, $type);
        [$headers, $rows] = $type->importer()->sample();

        return $this->csv('ornek-'.$type->value.'.csv', $headers, $rows);
    }

    public function upload(ImportUploadRequest $request, ImportType $type)
    {
        $this->allow($request, $type);
        $context = [];
        if ($type === ImportType::QuizQuestions) {
            $quiz = Quiz::find($request->integer('quiz_id'));
            if (! $quiz) {
                return back()->withErrors(['quiz_id' => __('Sınav seçin.')])->withInput();
            }
            $this->authorize('update', $quiz);
            $context['quiz_id'] = $quiz->id;
        }

        $file = $request->file('file');
        try {
            $parsed = TabularFile::read($file->getRealPath(), strtolower($file->getClientOriginalExtension()));
        } catch (ImportFileException $e) {
            return back()->withErrors(['file' => $e->getMessage()])->withInput();
        }

        $mapping = $type->importer()->mapHeaders($parsed['headers']);
        if ($mapping['missing'] !== []) {
            return back()->withErrors(['file' => __('Zorunlu sütun bulunamadı: :c. Örnek dosyadaki başlıkları kullanın.', ['c' => implode(', ', $mapping['missing'])])])->withInput();
        }

        $token = $this->store->put($type, $request->user(), $context, Str::limit($file->getClientOriginalName(), 120, ''), $parsed['headers'], $parsed['rows']);

        return redirect()->route('admin.imports.preview', $token);
    }

    public function preview(Request $request, string $token)
    {
        [$data, $type, $context] = $this->load($request, $token);
        $view = ['token' => $token, 'type' => $type, 'file' => $data['file'], 'quiz' => $context['quiz'] ?? null];

        if ($data['result'] !== null) {
            return view('admin.imports.preview', $view + ['result' => ImportResult::fromArray($data['result']), 'preview' => null]);
        }

        $preview = $type->importer()->preview($data['headers'], $data['rows'], $request->user(), $context);

        return view('admin.imports.preview', $view + ['result' => null, 'preview' => $preview]);
    }

    public function commit(ImportCommitRequest $request, string $token)
    {
        [$data, $type, $context] = $this->load($request, $token);
        if ($data['result'] !== null) {
            return redirect()->route('admin.imports.preview', $token); // çift gönderim
        }

        $options = ['send_reset' => $type === ImportType::Users && $request->boolean('send_reset')];
        $result = $type->importer()->commit($data['headers'], $data['rows'], $request->user(), $context, $options);
        $this->store->complete($token, $data, $result);

        return redirect()->route('admin.imports.preview', $token)->with('status', __('İçe aktarma tamamlandı.'));
    }

    public function discard(Request $request, string $token)
    {
        [$data, $type, $context] = $this->load($request, $token);
        $this->store->forget($token);
        $params = isset($context['quiz']) ? ['type' => $type->value, 'sinav' => $context['quiz']->id] : ['type' => $type->value];

        return redirect()->route('admin.imports.create', $params)->with('status', __('Önizleme silindi; hiçbir kayıt değişmedi.'));
    }

    /** Hatalı satırlar: özgün sütunlar + "Hata" sütunu; düzeltip yeniden yüklenebilir. */
    public function errors(Request $request, string $token)
    {
        [$data, $type, $context] = $this->load($request, $token);
        abort_if($data['result'] !== null, 404);
        $preview = $type->importer()->preview($data['headers'], $data['rows'], $request->user(), $context);

        $rows = array_map(fn ($row) => [...array_pad($row->raw, count($data['headers']), ''), implode(' ', $row->errors)], $preview->errorRows());

        return $this->csv('hatali-satirlar-'.$type->value.'.csv', [...$data['headers'], 'Hata'], $rows);
    }

    /** @return array{0: array, 1: ImportType, 2: array} */
    private function load(Request $request, string $token): array
    {
        $data = $this->store->get($token, $request->user());
        abort_if($data === null, 404, __('Önizleme bulunamadı veya süresi doldu; dosyayı yeniden yükleyin.'));
        $type = ImportType::from($data['type']);
        $this->allow($request, $type);

        $context = [];
        if ($type === ImportType::QuizQuestions) {
            $quiz = Quiz::with('course')->findOrFail((int) ($data['context']['quiz_id'] ?? 0));
            $this->authorize('update', $quiz);
            $context['quiz'] = $quiz;
        }

        return [$data, $type, $context];
    }

    private function allow(Request $request, ImportType $type): void
    {
        abort_unless($type->allows($request->user()), 403);
    }

    /** @return array<int, string> düzenlenebilir sınavlar: "Kurs — Sınav" */
    private function quizOptions(Request $request): array
    {
        return Quiz::visibleTo($request->user())->with('course:id,title,instructor_id')->get()
            ->filter(fn (Quiz $q) => $request->user()->can('update', $q))
            ->sortBy(fn (Quiz $q) => ($q->course?->title ?? '').' '.$q->title)
            ->mapWithKeys(fn (Quiz $q) => [$q->id => ($q->course?->title ? $q->course->title.' — ' : '').$q->title])->all();
    }

    /** UTF-8 BOM'lu, ";" ayraçlı CSV (Türkçe Excel doğrudan açar). */
    private function csv(string $name, array $headers, array $rows)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(ImportValue::safeCell(...), $row), ';', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
