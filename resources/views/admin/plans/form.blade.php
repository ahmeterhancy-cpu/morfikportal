@php($picked = array_map('intval', old('courses', $p?->courses->pluck('id')->all() ?? [])))
<x-layouts.admin :title="$p ? $p->name : __('Yeni plan')" :subtitle="__('Abonelik planı')">
    <x-slot:actions>
        <span class="hidden sm:inline-flex"><x-ui.button :href="route('admin.plans.index')" variant="ghost" size="sm">{{ __('Planlar') }}</x-ui.button></span>
        @if ($p)<x-ui.button :href="route('admin.plans.subscribers', ['plan' => $p->id, 'durum' => 'tumu'])" variant="secondary" size="sm">{{ __('Aboneler') }}</x-ui.button>@endif
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <form method="POST" action="{{ $p ? route('admin.plans.update', $p) : route('admin.plans.store') }}" x-data="{ all: @js((bool) old('includes_all_courses', $p?->includes_all_courses ?? false)) }">
        @csrf @if ($p) @method('PUT') @endif
        <x-admin.section :title="__('Plan')" icon="repeat">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-3"><x-ui.input name="name" :label="__('Plan adı')" :value="old('name', $p?->name)" required /></div>
                <div class="sm:col-span-3"><x-ui.textarea name="description" :label="__('Açıklama')" rows="2">{{ $p?->description }}</x-ui.textarea></div>
                <x-ui.select name="period" :label="__('Dönem')" :value="old('period', $p?->period?->value ?? 'monthly')" :options="\App\Enums\SubscriptionPeriod::options()" />
                <x-ui.input name="price" :label="__('Fiyat (₺)')" :value="old('price', $p ? \App\Support\Money::format($p->price, false) : '')" inputmode="decimal" required />
                <x-ui.input name="sort_order" type="number" min="0" :label="__('Sıra')" :value="old('sort_order', $p?->sort_order ?? 0)" />
            </div>
        </x-admin.section>

        <x-admin.section :title="__('Üyelik avantajları')" icon="star">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2"><x-ui.textarea name="features" :label="__('Plan maddeleri (her satıra bir madde)')" rows="5">{{ implode("\n", $p?->features ?? []) }}</x-ui.textarea></div>
                <x-ui.input name="member_discount" type="number" min="0" max="90" :label="__('Üye indirimi (%)')" :value="old('member_discount', $p?->member_discount ?? 0)" />
            </div>
        </x-admin.section>

        <x-admin.section :title="__('Kapsanan eğitimler')" icon="book">
            <x-ui.switch name="includes_all_courses" :checked="$p?->includes_all_courses ?? false" x-model="all">{{ __('Tüm online eğitimleri kapsar') }}</x-ui.switch>
            <div class="mt-3 grid max-h-64 gap-1 overflow-auto rounded-md border border-line p-2 sm:grid-cols-2" x-show="!all">
                @forelse ($courses as $id => $title)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="courses[]" value="{{ $id }}" class="size-4 rounded border-line-strong text-brand" @checked(in_array($id, $picked, true))> <span class="min-w-0 break-words">{{ $title }}</span></label>@empty<p class="text-sm text-muted">{{ __('Eğitim yok.') }}</p>@endforelse
            </div>
        </x-admin.section>

        <x-admin.section :title="__('Satış')" icon="toggle">
            <x-ui.switch name="is_active" :checked="$p?->is_active ?? true">{{ __('Satışta (üyelik sayfasında görünür)') }}</x-ui.switch>
        </x-admin.section>

        <div class="mt-6"><x-ui.button type="submit">{{ $p ? __('Kaydet') : __('Planı ekle') }}</x-ui.button></div>
    </form>

    @if ($p)
        <form method="POST" action="{{ route('admin.plans.destroy', $p) }}" class="mt-8" onsubmit="return confirm(@js(__('Plan silinsin mi? Abonesi varsa pasife alınır.')))">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Planı sil') }}</x-ui.button></form>
    @endif
</x-layouts.admin>
