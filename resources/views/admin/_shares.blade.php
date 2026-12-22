{{-- Ürün bazlı pay oranı. Üçü de boşsa Ayarlar'daki varsayılan oran kullanılır. --}}
@php($d = app(\App\Services\Earnings\EarningsService::class)->defaults())
<div class="space-y-2">
    <p class="text-sm font-medium">{{ __('Pay oranı (%)') }}</p>
    <div class="grid grid-cols-3 gap-3">
        <x-ui.input name="share_system_pct" type="number" min="0" max="100" :label="__('Sistem')" :value="$model?->share_system_pct" :placeholder="$d['system']" />
        <x-ui.input name="share_manager_pct" type="number" min="0" max="100" :label="__('Yönetici')" :value="$model?->share_manager_pct" :placeholder="$d['manager']" />
        <x-ui.input name="share_instructor_pct" type="number" min="0" max="100" :label="__('Eğitmen')" :value="$model?->share_instructor_pct" :placeholder="$d['instructor']" />
    </div>
    <p class="text-xs text-muted">{{ __('Boş bırakırsanız varsayılan oran (:s / :m / :i) uygulanır. Doldurursanız toplam 100 olmalı. Eğitmen atanmamış üründe pay oluşmaz.', ['s' => $d['system'], 'm' => $d['manager'], 'i' => $d['instructor']]) }}</p>
</div>
