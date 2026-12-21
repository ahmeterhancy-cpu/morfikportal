<form method="POST" action="{{ url('/bulten') }}" class="flex flex-col gap-3 sm:flex-row">
    @csrf
    <div class="flex-1"><x-ui.input name="email" type="email" placeholder="{{ __('E-posta adresiniz') }}" aria-label="{{ __('E-posta') }}" required /></div>
    <x-ui.button type="submit">{{ __('Abone ol') }}</x-ui.button>
</form>
