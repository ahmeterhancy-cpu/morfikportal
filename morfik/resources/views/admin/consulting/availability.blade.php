@php($days = [1 => __('Pazartesi'), 2 => __('Salı'), 3 => __('Çarşamba'), 4 => __('Perşembe'), 5 => __('Cuma'), 6 => __('Cumartesi'), 7 => __('Pazar')])
<x-layouts.admin :title="__('Danışmanlık')">
    @include('admin.consulting._tabs', ['tab' => 'musaitlik'])
    @if ($instructors->count() > 1)<form method="GET" class="mb-5 w-64"><x-ui.select name="egitmen" :label="__('Eğitmen')" :value="$instructor->id" :options="$instructors->pluck('name', 'id')->all()" onchange="this.form.submit()" /></form>@endif
    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <x-ui.card class="space-y-4"><h2 class="text-lg">{{ __('Haftalık müsaitlik') }}</h2>
            <ul class="space-y-2 text-sm">@forelse ($rules as $r)<li class="flex items-center justify-between rounded-md border border-line px-3 py-2"><span>{{ $days[$r->weekday] }} {{ substr($r->start_time, 0, 5) }}–{{ substr($r->end_time, 0, 5) }} <span class="text-muted">({{ $r->slot_minutes }} dk)</span></span><form method="POST" action="{{ route('admin.consulting.rules.destroy', $r) }}">@csrf @method('DELETE')<button class="text-danger">{{ __('Sil') }}</button></form></li>@empty<li class="text-muted">{{ __('Henüz müsaitlik tanımlı değil.') }}</li>@endforelse</ul>
            <form method="POST" action="{{ route('admin.consulting.rules.store') }}" class="grid gap-3 sm:grid-cols-2 border-t border-line pt-4">@csrf<input type="hidden" name="instructor_id" value="{{ $instructor->id }}">
                <x-ui.select name="weekday" :label="__('Gün')" :options="$days" /><x-ui.input name="slot_minutes" type="number" :label="__('Adım (dk)')" value="60" />
                <x-ui.input name="start_time" type="time" :label="__('Başlangıç')" value="10:00" /><x-ui.input name="end_time" type="time" :label="__('Bitiş')" value="17:00" />
                <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">{{ __('Ekle') }}</x-ui.button></div></form></x-ui.card>
        <x-ui.card class="space-y-4"><h2 class="text-lg">{{ __('Tarih istisnaları') }}</h2>
            <ul class="space-y-2 text-sm">@forelse ($exceptions as $e)<li class="flex items-center justify-between rounded-md border border-line px-3 py-2"><span>{{ tr_date($e->date) }} · {{ $e->is_available ? __('Ek mesai') : __('Kapalı') }} @if ($e->start_time){{ substr($e->start_time, 0, 5) }}–{{ substr($e->end_time, 0, 5) }}@else {{ __('(tüm gün)') }}@endif</span><form method="POST" action="{{ route('admin.consulting.exceptions.destroy', $e) }}">@csrf @method('DELETE')<button class="text-danger">{{ __('Sil') }}</button></form></li>@empty<li class="text-muted">{{ __('İstisna yok.') }}</li>@endforelse</ul>
            <form method="POST" action="{{ route('admin.consulting.exceptions.store') }}" class="grid gap-3 sm:grid-cols-2 border-t border-line pt-4">@csrf<input type="hidden" name="instructor_id" value="{{ $instructor->id }}">
                <x-ui.input name="date" type="date" :label="__('Tarih')" required /><x-ui.select name="is_available" :label="__('Tür')" :options="['0' => __('Kapalı'), '1' => __('Ek mesai')]" />
                <x-ui.input name="start_time" type="time" :label="__('Başlangıç (boş = tüm gün)')" /><x-ui.input name="end_time" type="time" :label="__('Bitiş')" />
                <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">{{ __('Ekle') }}</x-ui.button></div></form></x-ui.card>
    </div>
</x-layouts.admin>
