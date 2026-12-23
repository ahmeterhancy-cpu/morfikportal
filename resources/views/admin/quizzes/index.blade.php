<x-layouts.admin :title="__('Sınavlar')" :subtitle="__('Tüm kursların sınavları')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-1 flex-wrap items-end gap-2" role="search">
            <div class="min-w-56 flex-1 sm:max-w-sm"><x-ui.input name="q" :value="$search" :placeholder="__('Sınav veya kurs ara')" :aria-label="__('Ara')" class="!h-10" /></div>
            <label class="flex h-10 items-center gap-2 text-sm"><input type="checkbox" name="durum" value="bekleyen" @checked(request('durum') === 'bekleyen') class="size-4 rounded border-line-strong text-brand" onchange="this.form.submit()"> {{ __('Değerlendirme bekleyenler') }}</label>
            <x-ui.button type="submit" variant="secondary" size="sm">{{ __('Ara') }}</x-ui.button>
        </form>
        @if ($courses->isNotEmpty())
            <details class="relative">
                <summary class="inline-flex h-9 cursor-pointer list-none items-center gap-2 rounded-md border border-brand bg-brand px-3 text-sm font-medium text-white hover:bg-brand-700">+ {{ __('Yeni sınav') }}</summary>
                <form method="POST" action="{{ route('admin.quizzes.store') }}" class="absolute right-0 z-20 mt-2 w-80 space-y-3 rounded-lg border border-line bg-surface p-4 shadow-pop">@csrf
                    <x-ui.select name="course_id" :label="__('Kurs')" :options="$courses" :placeholder="__('Seçin')" required />
                    <x-ui.input name="title" :label="__('Sınav adı')" required />
                    <x-ui.input name="pass_score" type="number" min="1" max="100" :label="__('Geçme notu (%)')" value="70" />
                    <x-ui.button type="submit" size="sm" class="w-full">{{ __('Oluştur') }}</x-ui.button>
                </form>
            </details>
        @endif
    </div>

    <div class="mt-5 overflow-x-auto rounded-lg border border-line bg-surface shadow-card">
        <table class="w-full min-w-[46rem] text-sm">
            <thead class="border-b border-line text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Sınav') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Kurs') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Soru') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Deneme') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Ort. puan') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Bekleyen') }}</th>
                    <th class="px-4 py-3"><span class="sr-only">{{ __('İşlemler') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($quizzes as $quiz)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3">
                            @can('update', $quiz)<a href="{{ route('admin.quizzes.edit', $quiz) }}" class="font-medium hover:text-brand">{{ $quiz->title }}</a>@else<span class="font-medium">{{ $quiz->title }}</span>@endcan
                            <span class="block text-xs text-muted">{{ __('Geçme %:n', ['n' => $quiz->pass_score]) }}@if ($quiz->time_limit_minutes) · {{ __(':m dk', ['m' => $quiz->time_limit_minutes]) }}@endif @if ($quiz->max_attempts) · {{ __(':n hak', ['n' => $quiz->max_attempts]) }}@endif</span>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $quiz->course?->title }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $quiz->questions_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $quiz->finished_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $quiz->avg_score !== null ? '%'.round($quiz->avg_score) : '—' }}</td>
                        <td class="px-4 py-3 text-right">@if ($quiz->pending_count)<x-ui.badge tone="warning">{{ $quiz->pending_count }}</x-ui.badge>@else<span class="text-muted">—</span>@endif</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.quizzes.attempts', $quiz) }}" class="text-brand hover:underline">{{ __('Denemeler') }}</a>
                            @can('update', $quiz)<span class="text-line-strong" aria-hidden="true">·</span> <a href="{{ route('admin.quizzes.edit', $quiz) }}" class="text-brand hover:underline">{{ __('Düzenle') }}</a>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-muted">{{ $search !== '' ? __('Sonuç bulunamadı.') : __('Henüz sınav yok.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $quizzes->links() }}</div>
</x-layouts.admin>
