<?php

/*
|--------------------------------------------------------------------------
| Morfik Portal — uygulama ayarları
|--------------------------------------------------------------------------
|
| Ortamdan gelen değerler ve ayar varsayılanları. Yönetim panelinden
| düzenlenen içerik (iletişim, banka bilgisi, satıcı unvanı vb.)
| `settings` tablosundadır; `defaults` yalnızca başlangıç değeridir.
| Erişim: setting('contact.phone'), feature('certificates').
|
*/

return [

    'brand' => [
        'name' => env('APP_NAME', 'Morfik Portal'),
    ],

    // Güvenilen vekil sunucular (Cloudflare IP aralıkları vb.), virgülle
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),

    /*
    | Modül anahtarları (false = gizli: menü/footer/sitemap bağlantısı kalkar,
    | adresler 404 verir; kod ve veri durur). İlk sürümde hepsi AÇIK.
    | Ayrıca yönetim › Ayarlar'dan değiştirilebilir (settings 'features.*'
    | ayarı varsa config'i ezer, bkz. feature() yardımcısı).
    */
    'features' => [
        'certificates' => (bool) env('CERTIFICATES', true),      // sertifika + doğrulama sayfası
        'appointments' => (bool) env('APPOINTMENTS', true),      // danışmanlık randevuları
        'event_capacity' => (bool) env('EVENT_CAPACITY', true),  // yüz yüze kontenjan + bekleme listesi
        'membership_page' => (bool) env('MEMBERSHIP_PAGE', true), // /uyelik sayfası
        'shop' => (bool) env('SHOP', true),                       // mağaza: dijital + fiziksel ürün satışı
        'blog' => (bool) env('BLOG', true),                       // blog (yazılar, kategoriler, RSS)
    ],

    // İçerik güvenliği politikası (SecurityHeaders). Tiko alan adları docs/06 doğrulanınca eklenir.
    'csp' => [
        'enabled' => (bool) env('CSP_ENABLED', true),
        'frame_src' => array_filter(array_map('trim', explode(',', (string) env('CSP_EXTRA_FRAME', '')))),
        'form_action' => array_filter(array_map('trim', explode(',', (string) env('CSP_EXTRA_FORM', '')))),
    ],

    'currency' => [
        'code' => 'TRY',
        'symbol' => '₺',
        'thousands_separator' => '.',
        'decimal_separator' => ',',
    ],

    'date_format' => 'd.m.Y',

    /*
    | Ops uç noktası (SSH yerine). OPS_TOKEN boşsa /_ops/* 404 döner.
    */
    'ops' => [
        'token' => env('OPS_TOKEN'),
        'allowed_ips' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('OPS_ALLOWED_IPS', ''))
        ))),
        // Yanlış denemeler: IP başına bu sayıda denemeden sonra kilit.
        'max_attempts' => (int) env('OPS_MAX_ATTEMPTS', 5),
        'decay_seconds' => (int) env('OPS_DECAY_SECONDS', 900),
        // make-admin eylemi bu e-postadaki kayıtlı kullanıcıya yönetici rolü verir (iş bitince boşaltın).
        'admin_email' => env('OPS_ADMIN_EMAIL'),
        'admin_password' => env('OPS_ADMIN_PASSWORD'),
        'admin_name' => env('OPS_ADMIN_NAME', 'Yönetici'),
        // Doluysa `down` bakım modu bu gizli adresle atlanır: https://site/<gizli> (yönetici hazırlık yapabilsin)
        'maintenance_secret' => env('OPS_MAINTENANCE_SECRET'),
    ],

    /*
    | Ayar varsayılanları. Gerçek değerler settings tablosundan gelir
    | (ProductionSeeder doldurur, yönetim panelinden düzenlenir).
    | [Köşeli] değerler yer tutucudur; yayından önce değiştirilir.
    */
    'defaults' => [
        // Satış payları (yüzde, toplam 100). Kurs bazında ezilebilir. hold_days: iade süresi; dolunca pay ödenebilir olur.
        'commission' => [
            'system_pct' => 15,
            'manager_pct' => 15,
            'instructor_pct' => 70,
            'hold_days' => 14,
            'manager_user_id' => null,
        ],
        'site' => [
            'name' => 'Morfik Portal',
            'tagline' => 'Kendine yeni bir kapı aç.',
        ],
        'company' => [
            'title' => 'Morfik Portal', // tam yasal unvan sonra girilecek (docs/11 #6)
            'tax_office' => '[Vergi dairesi]',
            'tax_number' => '[Vergi no]',
        ],
        'contact' => [
            'phone' => '[Telefon]',
            'email' => '[E-posta]',
            'address' => '[Adres]',
            'whatsapp' => '[WhatsApp numarası]',
        ],
        'social' => [
            'instagram' => '',
            'youtube' => '',
            'x' => '',
            'facebook' => '',
        ],
        'appointments' => [
            'cancel_hours' => 24,
            'reminder_hours' => 24,
            'link_visible_minutes' => 15,
        ],
        'payment' => [
            'card_enabled' => true,
            'bank_transfer_enabled' => true,
            'bank_transfer_expiry_days' => 3,
            'bank_accounts' => [],
        ],
        'orders' => ['number_start' => 1001],
        // Kargo (kuruş): bölge başına sabit ücret; free_over tutarı ve üzeri ücretsiz (0 = ücretsiz kargo yok)
        'shipping' => [
            'kktc' => ['fee' => 9000, 'free_over' => 150000],
            'tr' => ['fee' => 15000, 'free_over' => 250000],
        ],
        'legal' => [
            // Yasal metinler yayımlanana kadar kayıt ve ödeme kapalı (docs/05 › Yasal)
            'published' => false,
        ],
    ],

    // Ödeme: tiko | fake (Tiko ayrıntıları docs/06'da doğrulanacak, Faz 5)
    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'fake'),
        'tiko' => [
            'test_mode' => (bool) env('TIKO_TEST_MODE', true),
            // Anahtar adları Tiko dokümanı gelince eklenir.
        ],
        'bank_transfer_expiry_days' => (int) env('BANK_TRANSFER_EXPIRY_DAYS', 3),
    ],

    'video' => [
        'driver' => env('VIDEO_PROVIDER', 'fake'), // bunny | vimeo | youtube | fake (ders başına da seçilebilir)
        'bunny' => [
            'library_id' => env('BUNNY_LIBRARY_ID'),
            'token_key' => env('BUNNY_TOKEN_KEY'),
            'ttl' => (int) env('BUNNY_TOKEN_TTL', 3600),
            'cdn_host' => env('BUNNY_CDN_HOST'),
        ],
        'vimeo' => [
            'token' => env('VIMEO_TOKEN'),
        ],
    ],

    'meeting' => [
        'driver' => env('MEETING_DRIVER', 'manual'), // zoom | manual
        'zoom' => [
            'account_id' => env('ZOOM_ACCOUNT_ID'),
            'client_id' => env('ZOOM_CLIENT_ID'),
            'client_secret' => env('ZOOM_CLIENT_SECRET'),
        ],
    ],

    'messaging' => [
        'whatsapp_driver' => env('WHATSAPP_DRIVER', 'log'), // cloud | log
        'whatsapp' => [
            'phone_id' => env('WHATSAPP_PHONE_ID'),
            'token' => env('WHATSAPP_TOKEN'),
        ],
        'sms_driver' => env('SMS_DRIVER', 'log'),
    ],

    // e-Arşiv ilk sürümde yok (fatura manuel)
    'invoice' => [
        'driver' => env('INVOICE_DRIVER', 'null'),
    ],

];
