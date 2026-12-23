<?php

/**
 * Paylaşımlı hosting yayın paketi üretir (docs/08 › Paket oluşturma).
 *
 * Doğrudan değil, sarmalayıcılarla çalıştırın:
 *   DEPLOY_LAYOUT=b scripts/build-package.sh
 *   $env:DEPLOY_LAYOUT='b'; scripts\build-package.ps1
 *
 * Mantık PHP'de: Windows/Linux'ta aynı çalışır, Türkçe karakterli yolda
 * bozulmaz ve zip için harici araç gerektirmez (ZipArchive).
 *
 * Seçenekler (ortam değişkeni):
 *   DEPLOY_LAYOUT  a = tek klasör morfik/ (document root morfik/public)
 *                  b = morfik/ + public_html/ (varsayılan, docs/11 #1)
 *   SKIP_NPM=1     npm ci/build yerine yerel public/build kopyalanır (hızlı deneme)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
$layout = strtolower((string) (getenv('DEPLOY_LAYOUT') ?: 'b'));
$skipNpm = getenv('SKIP_NPM') === '1';

if (! in_array($layout, ['a', 'b'], true)) {
    fail("DEPLOY_LAYOUT 'a' veya 'b' olmalı, verilen: {$layout}");
}
if (! class_exists(ZipArchive::class)) {
    fail('PHP zip eklentisi gerekli.');
}

chdir($root);

step('Git durumu');
$hash = trim((string) shell_exec('git rev-parse --short HEAD'));
if ($hash === '') {
    fail('Git deposu veya commit bulunamadı. Paket son commit\'ten üretilir.');
}
if (trim((string) shell_exec('git status --porcelain --untracked-files=no')) !== '') {
    warn('Commit edilmemiş değişiklikler var; pakete GİRMEZ (paket HEAD\'den üretilir).');
}

date_default_timezone_set('Asia/Famagusta');
$stamp = date('Ymd-Hi');
$deploy = $root.'/deploy';
$work = $deploy.'/build';
$app = $work.'/morfik';
$zipName = "morfik-{$stamp}-{$hash}-{$layout}.zip";

step('Temiz kopya (git archive HEAD)');
removeDir($work);
mkdir($app, 0775, true);
$sourceZip = $deploy.'/.source.zip';
run('git archive --format=zip -o '.escapeshellarg($sourceZip).' HEAD');
$zip = new ZipArchive();
if ($zip->open($sourceZip) !== true || ! $zip->extractTo($app)) {
    fail('git archive çıkarılamadı.');
}
$zip->close();
unlink($sourceZip);

step('composer install --no-dev');
chdir($app);
run('composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-progress');

step($skipNpm ? 'Ön yüz: yerel public/build kopyalanıyor (SKIP_NPM=1)' : 'npm ci && npm run build');
if ($skipNpm) {
    if (! is_file($root.'/public/build/manifest.json')) {
        fail('Yerel public/build yok; önce npm run build çalıştırın.');
    }
    copyDir($root.'/public/build', $app.'/public/build');
} else {
    run('npm ci --no-audit --no-fund');
    run('npm run build');
    removeDir($app.'/node_modules');
}
removeDir($app.'/public/hot');

step('Önbellek temizliği ve storage iskeleti');
foreach (glob($app.'/bootstrap/cache/*.php') ?: [] as $file) {
    unlink($file);
}
foreach ([
    'storage/app/private', 'storage/app/public', 'storage/app/backups',
    'storage/framework/cache/data', 'storage/framework/sessions',
    'storage/framework/views', 'storage/logs', 'storage/fonts', 'public/uploads',
] as $dir) {
    if (! is_dir($app.'/'.$dir)) {
        mkdir($app.'/'.$dir, 0775, true);
    }
    if (! str_starts_with($dir, 'public/') && ! is_file($app.'/'.$dir.'/.gitignore')) {
        file_put_contents($app.'/'.$dir.'/.gitignore', "*\n!.gitignore\n");
    }
}
foreach (glob($app.'/storage/logs/*.log') ?: [] as $file) {
    unlink($file);
}

if ($layout === 'b') {
    step('Yöntem B: public/ → public_html/');
    $publicHtml = $work.'/public_html';
    rename($app.'/public', $publicHtml);

    $index = file_get_contents($publicHtml.'/index.php');
    $patched = str_replace("__DIR__.'/../", "__DIR__.'/../morfik/", $index, $count);
    if ($count !== 3) {
        fail("public/index.php beklenen 3 yol yerine {$count} yol içeriyor; betiği güncelleyin.");
    }
    file_put_contents($publicHtml.'/index.php', $patched);

    // bootstrap/app.php bu dosyayı okuyup usePublicPath() uygular (web + cron).
    file_put_contents($app.'/bootstrap/public_path.php', "<?php\n\n// Paket betiği üretti (Yöntem B). bootstrap/ klasörüne göre public_html yolu.\nreturn '../../public_html';\n");
}

step('Zip');
$zipPath = $deploy.'/'.$zipName;
$out = new ZipArchive();
if ($out->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fail('Zip oluşturulamadı.');
}
$files = 0;
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($work, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($iterator as $item) {
    $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($work) + 1));
    if ($item->isDir()) {
        $out->addEmptyDir($relative);
    } else {
        $out->addFile($item->getPathname(), $relative);
        $files++;
    }
}
$out->close();

step('Değişen dosyalar');
chdir($root);
$lastTag = trim((string) shell_exec('git describe --tags --abbrev=0 --match "yayin-*" 2>'.(DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null')));
$changed = $lastTag !== ''
    ? "# {$lastTag} etiketinden bu yana değişenler\n".shell_exec('git diff --name-status '.escapeshellarg($lastTag).' HEAD')
    : "# Önceki yayın etiketi (yayin-*) yok: ilk kurulum, tüm paketi yükleyin.\n";
file_put_contents($deploy.'/changed-files.txt', $changed);

removeDir($work);

$size = round(filesize($zipPath) / 1048576, 1);
echo "\n\033[32mHazır:\033[0m deploy/{$zipName} ({$files} dosya, {$size} MB, Yöntem ".strtoupper($layout).")\n";
echo "Değişen dosya listesi: deploy/changed-files.txt\n";
echo "Yükledikten sonra etiketleyin: git tag yayin-{$stamp}\n";

// --- yardımcılar ---

function step(string $message): void
{
    echo "\n\033[36m==> {$message}\033[0m\n";
}

function warn(string $message): void
{
    echo "\033[33mUYARI: {$message}\033[0m\n";
}

function fail(string $message): never
{
    fwrite(STDERR, "\033[31mHATA: {$message}\033[0m\n");
    exit(1);
}

function run(string $command): void
{
    passthru($command, $code);
    if ($code !== 0) {
        fail("Komut başarısız ({$code}): {$command}");
    }
}

function removeDir(string $dir): void
{
    if (! is_dir($dir) || is_link($dir)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        if ($item->isDir() && ! $item->isLink()) {
            rmdir($item->getPathname());
        } else {
            @chmod($item->getPathname(), 0666);
            unlink($item->getPathname());
        }
    }
    rmdir($dir);
}

function copyDir(string $from, string $to): void
{
    if (! is_dir($to)) {
        mkdir($to, 0775, true);
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($items as $item) {
        $target = $to.'/'.substr($item->getPathname(), strlen($from) + 1);
        $item->isDir() ? (is_dir($target) || mkdir($target, 0775, true)) : copy($item->getPathname(), $target);
    }
}
