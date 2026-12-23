<x-layouts.panel :title="$lesson->title">
    <div class="mx-auto max-w-lg py-10 text-center">
        <span class="mx-auto grid size-12 place-items-center rounded-full bg-warning-50 text-warning"><x-layouts.icon name="clock" class="size-6" /></span>
        <h1 class="mt-4 text-2xl">{{ __('Bu ders henüz açılmadı') }}</h1>
        <p class="mt-2 text-muted">{{ __(':t dersi :d tarihinde açılacak.', ['t' => $lesson->title, 'd' => $unlockAt->format('d.m.Y')]) }}</p>
        <div class="mt-6"><x-ui.button :href="route('panel.watch', $course->slug)" variant="secondary">{{ __('Derslere dön') }}</x-ui.button></div>
    </div>
</x-layouts.panel>
