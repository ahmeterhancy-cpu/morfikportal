<x-layouts.admin :title="$type->label()" :subtitle="__('İçe aktar')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.imports.template', $type->value)" variant="secondary" size="sm">{{ __('Örnek dosya') }}</x-ui.button>
        <x-ui.button :href="route('admin.imports.index')" variant="ghost" size="sm" class="hidden sm:inline-flex">{{ __('Tüm içe aktarmalar') }}</x-ui.button>
    </x-slot:actions>

    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="max-w-3xl">
        <x-admin.section :title="__('Dosya')" icon="file">
            <form method="POST" action="{{ route('admin.imports.upload', $type->value) }}" enctype="multipart/form-data" class="space-y-4">@csrf
                @if ($type === \App\Enums\ImportType::QuizQuestions)
                    @if ($quizzes === [])
                        <x-ui.alert tone="warning">{{ __('Düzenleyebileceğiniz sınav yok. Önce bir sınav oluşturun.') }}</x-ui.alert>
                    @else
                        <x-ui.select name="quiz_id" :label="__('Sınav')" :options="$quizzes" :value="$selectedQuiz" :placeholder="__('Seçin')" required />
                    @endif
                @endif
                <div>
                    <x-ui.label for="import-file">{{ __('CSV veya XLSX (en çok 2 MB, 2000 satır)') }}</x-ui.label>
                    <input id="import-file" type="file" name="file" required accept=".csv,.txt,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                           class="block w-full min-w-0 max-w-full text-sm file:mr-3 file:h-9 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:text-sm file:font-medium">
                    @error('file')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
                <x-ui.button type="submit">{{ __('Önizle') }}</x-ui.button>
            </form>
        </x-admin.section>

        <x-admin.section :title="__('Sütunlar')" icon="layout">
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="w-full min-w-[28rem] text-sm">
                    <thead class="border-b border-line text-left text-xs uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2 font-medium sm:px-6">{{ __('Başlık') }}</th><th class="px-5 py-2 font-medium sm:px-6">{{ __('Diğer kabul edilen adlar') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($columns as $key => $column)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-2 font-medium sm:px-6">{{ $column['label'] }}@if (in_array($key, $required, true)) <span class="text-danger" title="{{ __('Zorunlu') }}">*</span>@endif</td>
                                <td class="px-5 py-2 text-muted sm:px-6">{{ implode(', ', array_slice($column['aliases'], 0, 5)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.section>
    </div>
</x-layouts.admin>
