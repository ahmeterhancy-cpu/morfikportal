<?php

/**
 * Morfik Portal — tek seferlik hosting kontrol betiği (Faz 0).
 *
 * Kullanım: bu dosyayı rastgele bir adla (ör. kontrol-8f3a.php) public_html'e
 * yükleyin, tarayıcıda açın, çıktıyı docs/ilerleme.md'ye kopyalayın ve
 * DOSYAYI HEMEN SİLİN. Laravel gerektirmez; hiçbir şey değiştirmez.
 * İsteğe bağlı MySQL testi: ?db=1 (formdan bilgi girilir, kaydedilmez).
 */

declare(strict_types=1);

if (($_GET['db'] ?? '') === '1' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    echo '<!doctype html><meta charset="utf-8"><form method="post"><pre>Host <input name="host" value="localhost">
Veritabanı <input name="name">
Kullanıcı <input name="user">
Şifre <input name="pass" type="password">
<button>Test et</button></pre></form>';
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$rows = [];
$add = static function (string $group, string $name, string $value, ?bool $ok = null) use (&$rows): void {
    $rows[] = [$group, $name, $value, $ok];
};

// PHP
$add('PHP', 'Sürüm', PHP_VERSION, version_compare(PHP_VERSION, '8.3.0', '>='));
$add('PHP', 'SAPI', PHP_SAPI);
$add('PHP', 'php.ini', (string) php_ini_loaded_file());
$add('PHP', 'PHP_BINARY (cron için ipucu)', PHP_BINARY);

foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'bcmath', 'fileinfo', 'gd', 'intl', 'zip', 'curl', 'dom', 'filter', 'session', 'pdo_sqlite', 'imagick', 'opcache', 'Zend OPcache'] as $ext) {
    $required = ! in_array($ext, ['pdo_sqlite', 'imagick', 'opcache', 'Zend OPcache'], true);
    $loaded = extension_loaded($ext);
    $add('Eklenti', $ext, $loaded ? 'var' : 'YOK', $required ? $loaded : null);
}

if (extension_loaded('gd')) {
    $gd = gd_info();
    $add('Eklenti', 'GD WebP / JPEG', (! empty($gd['WebP Support']) ? 'WebP var' : 'WebP yok').' / '.(! empty($gd['JPEG Support']) ? 'JPEG var' : 'JPEG yok'));
}

// Kapalı fonksiyonlar
$disabled = array_filter(array_map('trim', explode(',', (string) ini_get('disable_functions'))));
$add('Fonksiyon', 'disable_functions', $disabled ? implode(', ', $disabled) : '(boş)');
foreach (['exec', 'shell_exec', 'proc_open', 'popen', 'symlink', 'putenv', 'set_time_limit', 'ignore_user_abort', 'fsockopen', 'curl_exec'] as $fn) {
    $usable = function_exists($fn) && ! in_array($fn, $disabled, true);
    // proc_open/exec/symlink kapalıysa mimari yine çalışır (docs/02); sadece raporlanır.
    $critical = in_array($fn, ['putenv', 'curl_exec'], true);
    $add('Fonksiyon', $fn, $usable ? 'açık' : 'KAPALI', $critical ? $usable : null);
}

// Gerçek symlink denemesi (geçici, hemen silinir)
$tmpDir = sys_get_temp_dir();
$target = @tempnam($tmpDir, 'rs_t');
$link = $tmpDir.DIRECTORY_SEPARATOR.'rs_link_'.bin2hex(random_bytes(4));
$symlinkWorks = $target && function_exists('symlink') && ! in_array('symlink', $disabled, true) && @symlink($target, $link);
$add('Fonksiyon', 'symlink gerçek deneme', $symlinkWorks ? 'çalışıyor' : 'çalışmıyor');
if ($symlinkWorks) {
    @unlink($link);
}
if ($target) {
    @unlink($target);
}

// Sınırlar
foreach (['memory_limit', 'max_execution_time', 'max_input_time', 'upload_max_filesize', 'post_max_size', 'max_input_vars', 'max_file_uploads', 'date.timezone', 'open_basedir', 'allow_url_fopen', 'opcache.enable', 'session.save_path'] as $ini) {
    $add('Ayar', $ini, (string) ini_get($ini));
}

// Dizinler
$doc = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
$add('Dizin', 'DOCUMENT_ROOT', $doc);
$add('Dizin', 'Bu betik', __FILE__);
$home = getenv('HOME') ?: dirname($doc);
$add('Dizin', 'Ev dizini (tahmini)', (string) $home);
$add('Dizin', 'Üst dizin yazılabilir mi (Yöntem B için)', is_writable(dirname($doc)) ? 'evet' : 'hayır');
$add('Dizin', 'Boş disk alanı', ($free = @disk_free_space($doc ?: __DIR__)) ? round($free / 1073741824, 2).' GB' : 'bilinmiyor');
$add('Dizin', 'Sunucu yazılımı', (string) ($_SERVER['SERVER_SOFTWARE'] ?? ''));
$add('Dizin', 'HTTPS', ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'evet' : 'hayır');
$add('Dizin', 'İstemci IP (OPS_ALLOWED_IPS için)', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
if (! empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $add('Dizin', 'X-Forwarded-For (proxy/CDN var)', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
}

// cPanel PHP CLI yolları (cron)
foreach (['/usr/local/bin/php', '/opt/cpanel/ea-php83/root/usr/bin/php', '/opt/cpanel/ea-php84/root/usr/bin/php', '/opt/alt/php83/usr/bin/php', '/opt/alt/php84/usr/bin/php'] as $cli) {
    $exists = @is_file($cli);
    if ($exists) {
        $add('Cron', 'PHP CLI', $cli);
    }
}

// İsteğe bağlı MySQL bağlantı testi
$dbResult = null;
if (($_GET['db'] ?? '') === '1' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO(
            'mysql:host='.($_POST['host'] ?: 'localhost').';dbname='.$_POST['name'].';charset=utf8mb4',
            (string) $_POST['user'],
            (string) $_POST['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
        );
        $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $add('MySQL', 'Sürüm', $version, (bool) preg_match('/^(8\.|10\.([6-9]|1\d)|1[1-9]\.)/', $version));
        $add('MySQL', 'sql_mode', (string) $pdo->query('SELECT @@sql_mode')->fetchColumn());
        $add('MySQL', 'Karakter seti', (string) $pdo->query('SELECT @@character_set_database')->fetchColumn());
        $add('MySQL', 'Saat dilimi', (string) $pdo->query('SELECT @@time_zone')->fetchColumn());
    } catch (Throwable $e) {
        $add('MySQL', 'Bağlantı', 'HATA: '.$e->getMessage(), false);
    }
}

// Çıktı
echo "Morfik Portal — hosting kontrolü\n";
echo 'Tarih: '.date('d.m.Y H:i:s T')."\n";
echo str_repeat('=', 72)."\n";
$group = '';
$fail = 0;
foreach ($rows as [$g, $name, $value, $ok]) {
    if ($g !== $group) {
        echo "\n[{$g}]\n";
        $group = $g;
    }
    $mark = $ok === null ? '   ' : ($ok ? '[+]' : '[!]');
    $fail += $ok === false ? 1 : 0;
    echo sprintf("%s %-42s %s\n", $mark, $name, $value);
}
echo "\n".str_repeat('=', 72)."\n";
echo $fail === 0 ? "Sonuç: zorunlu kontrollerin hepsi geçti.\n" : "Sonuç: {$fail} zorunlu kontrol başarısız ([!] satırları).\n";
echo "\nElle kontrol edilecekler (cPanel):\n";
echo "- Select PHP Version: 8.3/8.4 seçilebiliyor mu\n";
echo "- Domains: document root değiştirilebiliyor mu (Yöntem A) ya da public_html mi (Yöntem B)\n";
echo "- Remote MySQL menüsü var mı\n";
echo "- Cron Jobs menüsü ve yukarıdaki PHP CLI yolu\n";
echo "- E-posta: SMTP sunucusu, port ve saatlik gönderim limiti; inode limiti\n";
echo "\nMySQL testi için: ?db=1 adresini açıp formu gönderin (bilgi kaydedilmez).\n";
echo "\nBU DOSYAYI İŞ BİTİNCE SİLİN.\n";

