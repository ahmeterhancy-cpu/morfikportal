<?php

// Paketin varsayılanı base_path('public'); Yöntem B'de o klasör yok (public_html ayrı) ve PDF üretimi
// "Cannot resolve public path" ile düşer. Uygulamanın gerçek public yolu kullanılır. Diğer ayarlar
// paketin varsayılanlarından gelir (mergeConfigFrom).
return [
    'public_path' => public_path(),
];
