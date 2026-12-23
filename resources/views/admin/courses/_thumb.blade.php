{{-- Liste küçük kapak: görsel yoksa baş harf --}}
@php($thumb = upload_url($course->cover_path))
<span class="{{ $class }} grid aspect-[16/10] shrink-0 place-items-center overflow-hidden bg-brand-50 text-brand">
    @if ($thumb)<img src="{{ $thumb }}" alt="" loading="lazy" class="size-full object-cover">@else<span class="font-serif text-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($course->title, 0, 1)) }}</span>@endif
</span>
