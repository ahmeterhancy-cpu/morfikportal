<x-layouts.admin :title="__('İçe aktar')" :subtitle="__('CSV veya XLSX ile toplu kayıt')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <ul class="grid gap-4 md:grid-cols-3">
        @foreach ($types as $type)
            <li class="flex min-w-0 flex-col rounded-lg border border-line bg-surface p-5 shadow-card">
                <span class="grid size-9 place-items-center rounded-md bg-brand-50 text-brand"><x-layouts.icon :name="$type->icon()" class="size-5" /></span>
                <h2 class="mt-3 text-base font-semibold">{{ $type->label() }}</h2>
                <p class="mt-1 flex-1 text-sm text-muted">{{ $type->description() }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-ui.button :href="route('admin.imports.create', $type->value)" size="sm">{{ __('Dosya yükle') }}</x-ui.button>
                    <x-ui.button :href="route('admin.imports.template', $type->value)" variant="secondary" size="sm">{{ __('Örnek dosya') }}</x-ui.button>
                </div>
            </li>
        @endforeach
    </ul>
</x-layouts.admin>
