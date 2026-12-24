<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\Request;

/** Yönetim › Ayarlar. Gizli anahtarlar (Tiko, Zoom, WhatsApp, video) burada DEĞİL, yalnız .env'dedir. */
class SettingsController extends Controller
{
    public function edit(Request $request)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        return view('admin.settings', ['managers' => \App\Models\User::role('yonetici')->orderBy('name')->pluck('name', 'id')->all(), 'accounts' => array_pad(array_values((array) setting('payment.bank_accounts', [])), 3, ['bank' => '', 'holder' => '', 'iban' => '']), 'integrations' => \App\Services\Content\IntegrationStatus::all()]);
    }

    public function update(Request $request, Settings $settings)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        $v = $request->validate([
            'site.name' => ['required', 'string', 'max:120'], 'site.tagline' => ['nullable', 'string', 'max:200'],
            'site.meta_description' => ['nullable', 'string', 'max:300'], 'site.footer_text' => ['nullable', 'string', 'max:300'],
            'notifications.admin_email' => ['nullable', 'email', 'max:190'],
            'company.title' => ['required', 'string', 'max:200'], 'company.tax_office' => ['nullable', 'string', 'max:120'], 'company.tax_number' => ['nullable', 'string', 'max:30'],
            'contact.phone' => ['nullable', 'string', 'max:40'], 'contact.email' => ['nullable', 'email', 'max:190'], 'contact.address' => ['nullable', 'string', 'max:500'], 'contact.whatsapp' => ['nullable', 'string', 'max:40'],
            'social.instagram' => ['nullable', 'url'], 'social.youtube' => ['nullable', 'url'], 'social.x' => ['nullable', 'url'], 'social.facebook' => ['nullable', 'url'],
            'payment.bank_transfer_expiry_days' => ['required', 'integer', 'between:1,30'],
            'bank' => ['nullable', 'array', 'max:6'], 'bank.*.bank' => ['nullable', 'string', 'max:100'], 'bank.*.holder' => ['nullable', 'string', 'max:150'], 'bank.*.iban' => ['nullable', 'string', 'max:40'],
            'appointments.cancel_hours' => ['required', 'integer', 'between:0,168'], 'appointments.reminder_hours' => ['required', 'integer', 'between:1,168'],
            'appointments.link_visible_minutes' => ['required', 'integer', 'between:0,120'], 'appointments.min_lead_hours' => ['required', 'integer', 'between:0,168'],
            'appointments.default_meeting_url' => ['nullable', 'url'],
            'whatsapp.templates' => ['nullable', 'array'], 'whatsapp.templates.*' => ['nullable', 'string', 'regex:/^[a-z0-9_]{1,512}$/'],
            'commission.system_pct' => ['sometimes', 'required', 'integer', 'between:0,100'], 'commission.manager_pct' => ['sometimes', 'required', 'integer', 'between:0,100'], 'commission.instructor_pct' => ['sometimes', 'required', 'integer', 'between:0,100'],
            'commission.hold_days' => ['sometimes', 'required', 'integer', 'between:0,90'], 'commission.manager_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'shipping' => ['sometimes', 'array'], 'shipping.*.fee' => ['nullable', 'string', 'max:20'], 'shipping.*.free_over' => ['nullable', 'string', 'max:20'],
            'analytics.ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]+$/'], 'analytics.meta_pixel_id' => ['nullable', 'regex:/^\d{5,20}$/'],
        ], [], ['notifications.admin_email' => 'bildirim e-postası', 'site.name' => 'site adı', 'company.title' => 'şirket unvanı', 'analytics.ga4_id' => 'GA4 kimliği', 'analytics.meta_pixel_id' => 'Meta Pixel kimliği']);

        if (isset($v['commission']['system_pct'], $v['commission']['manager_pct'], $v['commission']['instructor_pct']) && $v['commission']['system_pct'] + $v['commission']['manager_pct'] + $v['commission']['instructor_pct'] !== 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['commission.instructor_pct' => __('Sistem, yönetici ve eğitmen paylarının toplamı 100 olmalı.')]);
        }

        foreach ($v as $group => $values) {
            if (! is_array($values) || in_array($group, ['bank', 'whatsapp', 'shipping'], true)) {
                continue;
            }
            foreach ($values as $key => $value) {
                $settings->set("{$group}.{$key}", is_numeric($value) && ! in_array($key, ['phone', 'whatsapp', 'tax_number', 'meta_pixel_id'], true) ? (int) $value : ($value === '' ? null : $value));
            }
        }

        $settings->set('payment.bank_accounts', collect($v['bank'] ?? [])->filter(fn ($a) => filled($a['iban'] ?? null))->map(fn ($a) => ['bank' => $a['bank'] ?? '', 'holder' => $a['holder'] ?? '', 'iban' => strtoupper(preg_replace('/\s+/', ' ', trim($a['iban'])))])->values()->all());
        $settings->set('whatsapp.templates', array_filter($v['whatsapp']['templates'] ?? [], fn ($t) => filled($t)));
        $settings->set('payment.card_enabled', $request->boolean('payment_card_enabled'));
        $settings->set('payment.bank_transfer_enabled', $request->boolean('payment_bank_transfer_enabled'));
        foreach (['certificates', 'appointments', 'event_capacity', 'membership_page', 'shop', 'blog'] as $feature) {
            // Formda olmayan anahtar (eski form) değiştirilmez
            if ($request->has("features_{$feature}")) {
                $settings->set("features.{$feature}", $request->boolean("features_{$feature}"));
            }
        }
        if (isset($v['shipping'])) {
            foreach (\App\Services\Shop\Shipping::REGIONS as $r) {
                $settings->set("shipping.{$r}", [
                    'fee' => \App\Support\Money::parse((string) ($v['shipping'][$r]['fee'] ?? '0')),
                    'free_over' => filled($v['shipping'][$r]['free_over'] ?? null) ? \App\Support\Money::parse((string) $v['shipping'][$r]['free_over']) : 0,
                ]);
            }
        }

        return back()->with('status', __('Ayarlar kaydedildi.'));
    }
}
