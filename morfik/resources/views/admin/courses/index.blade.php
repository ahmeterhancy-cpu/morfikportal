@php($isOnline = $type === 'online')
@php($base = $isOnline ? 'courses' : 'events')
<x-layouts.admin :title="$isOnline ? __('Kurslar') : __('Etkinlikler')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2">
            <div class="w-56"><x-ui.input name="q" :value="$filters['q'] ?? ''" :placeholder="__('Ara…')" aria-label="{{ __('Ara') }}" /></div>
            <div class="w-40"><x-ui.select name="durum" aria-label="{{ __('Durum') }}" :value="$filters['durum'] ?? ''" :options="\App\Enums\CourseStatus::options()" :placeholder="__('Tüm durumlar')" /></div>
            <x-ui.button type="submit" variant="secondary">{{ __('Filtrele') }}</x-ui.button>
        </form>
        @can('create', App\Models\Course::class)<x-ui.button :href="route('admin.'.$base.'.create')">{{ $isOnline ? __('Yeni kurs') : __('Yeni etkinlik') }}</x-ui.button>@endcan
    </div>

    <div class="mt-6 space-y-3 md:hidden">
        @foreach ($courses as $course)
            <x-ui.card :href="route('admin.'.$base.'.edit', $course)"><p class="font-medium">{{ $course->title }}</p><p class="mt-1 text-sm text-muted">{{ money($course->price) }} · {{ $course->status->label() }}</p></x-ui.card>
        @endforeach
    </div>
    <div class="mt-6 hidden overflow-x-auto rounded-lg border border-line bg-surface md:block">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-paper text-muted"><tr><th class="px-4 py-3">{{ __('Başlık') }}</th><th class="px-4 py-3">{{ __('Kategori') }}</th><th class="px-4 py-3">{{ __('Fiyat') }}</th><th class="px-4 py-3">{{ $isOnline ? __('Ders') : __('Oturum') }}</th><th class="px-4 py-3">{{ __('Durum') }}</th></tr></thead>
            <tbody>
                @forelse ($courses as $course)
                    <tr class="border-b border-line last:border-0 hover:bg-brand-50/40">
                        <td class="px-4 py-3"><a href="{{ route('admin.'.$base.'.edit', $course) }}" class="font-medium text-brand hover:underline">{{ $course->title }}</a>@if ($course->instructor)<p class="text-xs text-muted">{{ $course->instructor->name }}</p>@endif</td>
                        <td class="px-4 py-3">{{ $course->category?->name }}</td>
                        <td class="px-4 py-3">{{ money($course->price) }}</td>
                        <td class="px-4 py-3">{{ $isOnline ? $course->lessons_count : $course->sessions_count }}</td>
                        <td class="px-4 py-3"><x-ui.badge :tone="match($course->status->value) { 'published' => 'success', 'draft' => 'warning', default => 'neutral' }">{{ $course->status->label() }}</x-ui.badge></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-muted">{{ __('Kayıt yok.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $courses->links() }}</div>
</x-layouts.admin>
