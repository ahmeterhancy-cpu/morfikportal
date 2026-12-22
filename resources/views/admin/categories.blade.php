<x-layouts.admin :title="__('Kategoriler')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="max-w-4xl space-y-4">
        @foreach ($categories as $c)
            <x-ui.card padding="p-4"><details>
                <summary class="flex cursor-pointer items-center gap-4">
                    <span class="size-14 shrink-0 overflow-hidden rounded-md bg-brand-50">@if ($c->image_path)<img src="{{ upload_url($c->image_path) }}" alt="" class="size-full object-cover">@endif</span>
                    <span class="font-medium">{{ $c->name }} <span class="text-sm font-normal text-muted">· {{ __(':n kurs/etkinlik', ['n' => $c->courses_count]) }}</span></span>
                </summary>
                <div class="mt-4">@include('admin._category-form', ['action' => route('admin.categories.update', $c), 'method' => 'PUT', 'c' => $c])
                    <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="mt-3" onsubmit="return confirm('{{ __('Kategori silinsin mi?') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button></form></div>
            </details></x-ui.card>
        @endforeach
        <x-ui.card><h2 class="text-lg">{{ __('Yeni kategori') }}</h2><div class="mt-3">@include('admin._category-form', ['action' => route('admin.categories.store'), 'method' => 'POST', 'c' => null])</div></x-ui.card>
    </div>
</x-layouts.admin>
