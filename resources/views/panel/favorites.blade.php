<x-layouts.panel :title="__('Favorilerim')">
    <h1 class="text-3xl">{{ __('Favorilerim') }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="mt-6">
        @if ($favorites->isEmpty())
            <x-ui.empty :title="__('Henüz favoriniz yok')" :text="__('Eğitim ve etkinlik kartlarındaki kalbe dokunarak favorilerinize ekleyebilirsiniz.')"><x-ui.button :href="url('/egitimler')">{{ __('Eğitimleri keşfet') }}</x-ui.button></x-ui.empty>
        @else
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($favorites as $fav)<x-site.course-card :course="$fav->course" />@endforeach
            </div>
        @endif
    </div>
</x-layouts.panel>
