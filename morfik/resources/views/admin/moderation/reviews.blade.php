<x-layouts.admin :title="__('Yorumlar')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <form method="GET" class="mb-4 w-48"><x-ui.select name="durum" aria-label="{{ __('Durum') }}" :value="$durum" :options="\App\Enums\ReviewStatus::options()" onchange="this.form.submit()" /></form>
    <div class="max-w-3xl space-y-3">
        @forelse ($reviews as $r)
            <x-ui.card padding="p-4" class="space-y-2"><div class="flex flex-wrap items-center justify-between gap-2"><p class="font-medium">{{ $r->user->name }} <span class="text-sm font-normal text-muted">· {{ $r->course->title }}</span></p><span class="text-accent">{{ str_repeat('★', $r->rating) }}</span></div><p class="text-[0.95rem]">{{ $r->body }}</p>
                <form method="POST" action="{{ route('admin.reviews.update', $r) }}" class="flex gap-2">@csrf @method('PUT')@foreach (['approved' => __('Onayla'), 'rejected' => __('Reddet')] as $st => $label)<x-ui.button type="submit" name="status" value="{{ $st }}" size="sm" :variant="$st === 'approved' ? 'primary' : 'secondary'">{{ $label }}</x-ui.button>@endforeach</form></x-ui.card>
        @empty<x-ui.empty :title="__('Bu durumda yorum yok')" />@endforelse
        {{ $reviews->links() }}
    </div>
</x-layouts.admin>
