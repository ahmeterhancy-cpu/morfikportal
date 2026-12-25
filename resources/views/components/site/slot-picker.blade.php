{{-- Randevu gün + saat seçici: ay takviminde boş saati olan günler, altında o günün saatleri. Formun içinde kullanılır;
     seçim gizli "start" alanına "YYYY-AA-GG SS:DD" olarak yazılır. Slot (onay düğmesi vb.) aynı Alpine kapsamındadır (time). --}}
@props(['days' => [], 'selected' => null])
@php
    $keys = array_keys($days);
    $first = in_array($selected, $keys, true) ? $selected : ($keys[0] ?? null);
    $cfg = ['marked' => $keys, 'selected' => $first, 'today' => now()->format('Y-m-d'), 'months' => \App\Services\Events\SessionCalendar::monthNames(), 'view' => 'calendar'];
@endphp
<div x-data="monthCalendar(@js($cfg))" {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <input type="hidden" name="start" x-bind:value="selected && time ? selected + ' ' + time : ''">
    <x-ui.month-calendar :label="__('Müsait günler')" class="max-w-md" x-cloak />
    <fieldset>
        <legend class="mb-2 text-sm font-medium">{{ __('Saat') }}
            @foreach ($keys as $d)<span class="font-normal text-muted" x-show="selected === '{{ $d }}'" @if ($d !== $first) x-cloak @endif>— {{ tr_date_long($d) }}, {{ \Illuminate\Support\Carbon::parse($d)->locale('tr')->translatedFormat('l') }}</span>@endforeach
        </legend>
        @foreach ($days as $d => $times)
            <div class="flex flex-wrap gap-2" x-show="selected === '{{ $d }}'" @if ($d !== $first) x-cloak @endif>
                @foreach ($times as $t)
                    <button type="button" x-on:click="time = '{{ $t }}'" x-bind:aria-pressed="selected === '{{ $d }}' && time === '{{ $t }}' ? 'true' : 'false'"
                            x-bind:class="time === '{{ $t }}' ? 'border-brand bg-brand text-white' : 'border-line-strong hover:border-ink'"
                            class="rounded-md border px-3 py-2 text-sm tabular-nums">{{ $t }}</button>
                @endforeach
            </div>
        @endforeach
    </fieldset>
    {{ $slot }}
</div>
