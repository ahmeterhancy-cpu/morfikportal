@php($subject = $quiz ? $quiz->title : $type->label())
@php($backParams = $quiz ? ['type' => $type->value, 'sinav' => $quiz->id] : ['type' => $type->value])
<x-layouts.admin :title="$result ? __('İçe aktarma sonucu') : __('Önizleme')" :subtitle="$subject.' · '.$file">
    <x-slot:actions>
        <x-ui.button :href="route('admin.imports.create', $backParams)" variant="secondary" size="sm">{{ __('Yeni dosya') }}</x-ui.button>
    </x-slot:actions>

    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    @if ($result)
        <div class="max-w-3xl">
            <x-admin.section :title="__('Özet')" icon="chart">
                <dl class="grid gap-3 sm:grid-cols-2">
                    @forelse ($result->lines as $label => $n)
                        <div class="flex items-baseline justify-between gap-3 rounded-md bg-paper px-3 py-2"><dt class="text-sm text-muted">{{ $label }}</dt><dd class="text-lg font-semibold tabular-nums">{{ $n }}</dd></div>
                    @empty
                        <p class="text-sm text-muted">{{ __('Yazılan kayıt yok.') }}</p>
                    @endforelse
                    @if ($result->skipped)
                        <div class="flex items-baseline justify-between gap-3 rounded-md bg-danger-50 px-3 py-2"><dt class="text-sm text-danger">{{ __('Atlanan hatalı satır') }}</dt><dd class="text-lg font-semibold tabular-nums text-danger">{{ $result->skipped }}</dd></div>
                    @endif
                </dl>
                @if ($result->notes)
                    <ul class="mt-4 space-y-1 border-t border-line pt-4 text-sm text-warning">
                        @foreach ($result->notes as $note)<li class="break-words">{{ $note }}</li>@endforeach
                    </ul>
                @endif
                <div class="mt-5 flex flex-wrap gap-2">
                    @switch($type)
                        @case(\App\Enums\ImportType::Courses)<x-ui.button :href="route('admin.courses.index', ['sirala' => 'guncel'])" size="sm">{{ __('Kurslara git') }}</x-ui.button>@break
                        @case(\App\Enums\ImportType::QuizQuestions)<x-ui.button :href="route('admin.quizzes.edit', $quiz)" size="sm">{{ __('Sınava git') }}</x-ui.button>@break
                        @default<x-ui.button :href="route('admin.users.index')" size="sm">{{ __('Kullanıcılara git') }}</x-ui.button>
                    @endswitch
                </div>
            </x-admin.section>
        </div>
    @else
        @php($counts = $preview->counts())
        @php($valid = $preview->validCount())
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div class="rounded-lg border border-line bg-surface px-4 py-3 shadow-card"><dt class="text-xs text-muted">{{ __('Satır') }}</dt><dd class="text-xl font-semibold tabular-nums">{{ $preview->total() }}</dd></div>
            @foreach (\App\Enums\ImportRowStatus::cases() as $status)
                <div class="rounded-lg border border-line bg-surface px-4 py-3 shadow-card"><dt class="text-xs text-muted">{{ $status->label() }}</dt><dd @class(['text-xl font-semibold tabular-nums', 'text-danger' => $status === \App\Enums\ImportRowStatus::Error && $counts[$status->value] > 0])>{{ $counts[$status->value] }}</dd></div>
            @endforeach
        </dl>

        @if ($preview->unknownColumns)
            <x-ui.alert tone="warning" class="mt-4">{{ __('Tanınmayan sütunlar yok sayıldı: :c', ['c' => implode(', ', $preview->unknownColumns)]) }}</x-ui.alert>
        @endif

        <div class="mt-4 flex flex-wrap items-center gap-2 rounded-lg border border-line bg-surface p-4 shadow-card">
            <form method="POST" action="{{ route('admin.imports.commit', $token) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2"
                  x-data x-on:submit="$el.querySelector('button[type=submit]').disabled = true">@csrf
                @if ($type === \App\Enums\ImportType::Users)
                    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="send_reset" value="0"><input type="checkbox" name="send_reset" value="1" class="size-5 rounded border-line-strong text-brand"> {{ __('Yeni hesaplara parola sıfırlama bağlantısı gönder') }}</label>
                @endif
                <x-ui.button type="submit" :disabled="$valid === 0">{{ __('İçe aktar (:n satır)', ['n' => $valid]) }}</x-ui.button>
            </form>
            @if ($preview->errorCount())
                <x-ui.button :href="route('admin.imports.errors', $token)" variant="secondary">{{ __('Hatalı satırları indir') }}</x-ui.button>
            @endif
            <form method="POST" action="{{ route('admin.imports.discard', $token) }}" class="sm:ml-auto">@csrf @method('DELETE')
                <x-ui.button type="submit" variant="ghost">{{ __('Vazgeç') }}</x-ui.button>
            </form>
        </div>

        <div class="mt-5" x-data="{ filter: 'all' }">
            <nav class="mb-3 flex gap-1 overflow-x-auto" aria-label="{{ __('Satır filtresi') }}">
                @foreach (['all' => __('Tümü'), 'error' => __('Hatalı'), 'warning' => __('Uyarılı')] as $key => $label)
                    <button type="button" x-on:click="filter = @js($key)" :class="filter === @js($key) ? 'bg-surface font-semibold text-ink shadow-card' : 'text-muted hover:text-ink'" class="inline-flex h-9 shrink-0 items-center rounded-md px-3 text-sm">{{ $label }}</button>
                @endforeach
            </nav>

            <div class="overflow-x-auto rounded-lg border border-line bg-surface shadow-card">
                <table class="w-full min-w-[48rem] text-sm">
                    <thead class="border-b border-line text-left text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-4 py-3 font-medium">{{ __('Satır') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Durum') }}</th>
                            @foreach ($preview->columns as $label)<th class="px-4 py-3 font-medium">{{ $label }}</th>@endforeach
                            <th class="px-4 py-3 font-medium">{{ __('Not') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($preview->rows as $row)
                            @php($state = $row->state())
                            <tr x-show="filter === 'all' || (filter === 'error' && @js(! $row->ok())) || (filter === 'warning' && @js($row->warnings !== []))" class="align-top">
                                <td class="px-4 py-2.5 tabular-nums text-muted">{{ $row->line }}</td>
                                <td class="whitespace-nowrap px-4 py-2.5"><x-ui.badge :tone="$state->tone()">{{ $state->label() }}</x-ui.badge></td>
                                @foreach (array_keys($preview->columns) as $key)<td class="max-w-[16rem] break-words px-4 py-2.5">{{ $row->cells[$key] ?? '' }}</td>@endforeach
                                <td class="max-w-[22rem] px-4 py-2.5">
                                    @foreach ($row->errors as $message)<p class="break-words text-danger">{{ $message }}</p>@endforeach
                                    @foreach ($row->warnings as $message)<p class="break-words text-warning">{{ $message }}</p>@endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layouts.admin>
