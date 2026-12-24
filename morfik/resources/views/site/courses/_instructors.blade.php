{{-- Kursun eğitmenleri (sıralı): fotoğraf + ad; yayındaki profili olanlar profile bağlanır. --}}
@php($list = $course->instructors->isNotEmpty() ? $course->instructors : collect([$course->instructor])->filter())
@if ($list->isNotEmpty())
    <ul class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2" aria-label="{{ $list->count() > 1 ? __('Eğitmenler') : __('Eğitmen') }}">
        @foreach ($list as $person)
            @php($ip = $person->instructorProfile)
            <li class="flex min-w-0 items-center gap-2 text-sm">
                @if ($ip)
                    <x-site.avatar :profile="$ip" alt="" class="size-8 shrink-0 rounded-full text-xs" />
                @else
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand" aria-hidden="true">{{ mb_strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                @endif
                @if ($ip?->is_public)
                    <a href="{{ url('/egitmenler/'.$ip->slug) }}" class="truncate font-medium underline-offset-2 hover:text-brand hover:underline">{{ $person->name }}</a>
                @else
                    <span class="truncate font-medium">{{ $person->name }}</span>
                @endif
            </li>
        @endforeach
    </ul>
@endif
