<?php

namespace App\Actions\Content;

use App\Enums\PageStatus;
use App\Models\LegalVersion;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\Slugger;
use App\Support\Html;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sayfa / yasal metin kaydı. Yasal metin yer tutucuyla yayımlanamaz; yayımlanmış metin değişince sürüm artar
 * ve her yayımlanan sürümün kopyası legal_versions'a yazılır (onay kayıtlarındaki sürüm numarasıyla eşleşir).
 */
class SavePage
{
    /** Serbest sayfa adresi olarak kullanılamayacak değerler */
    public const RESERVED = ['yeni', 'hakkimizda'];

    public function handle(Page $page, array $data, User $by): Page
    {
        $body = Html::clean($data['body'] ?? null);
        $publish = ($data['status'] ?? 'draft') === PageStatus::Published->value;

        if ($publish) {
            if (blank(strip_tags((string) $body))) {
                throw ValidationException::withMessages(['body' => __('Boş içerik yayımlanamaz.')]);
            }
            if ($page->kind === 'legal' && preg_match('/\[[^\]]*(hazırlanacak|Taslak|taslak)[^\]]*\]/u', (string) $body)) {
                throw ValidationException::withMessages(['body' => __('Yer tutucu ([… hazırlanacak]) içeren yasal metin yayımlanamaz. Gerçek metni girin.')]);
            }
        }

        return DB::transaction(function () use ($page, $data, $body, $publish, $by) {
            $wasPublished = $page->exists && $page->status === PageStatus::Published;
            $changed = $body !== $page->body;

            if (! $page->exists) {
                $page->kind = 'page';
                $page->slug = Slugger::unique(Page::class, ($data['slug'] ?? null) ?: $data['title'], null, 'sayfa', self::RESERVED);
            } elseif (! $page->isSystem() && filled($data['slug'] ?? null) && $data['slug'] !== $page->slug) {
                $page->slug = Slugger::unique(Page::class, $data['slug'], $page->id, 'sayfa', self::RESERVED);
            }

            $page->fill([
                'title' => $data['title'], 'body' => $body, 'status' => $data['status'],
                'meta_title' => $data['meta_title'] ?? null, 'meta_description' => $data['meta_description'] ?? null,
                'show_in_footer' => $page->kind === 'legal' ? false : (bool) ($data['show_in_footer'] ?? false),
            ]);

            if ($page->kind === 'legal' && $publish && $changed
                && ($wasPublished || LegalVersion::where('page_id', $page->id)->where('version', $page->version)->exists())) {
                $page->version++;
            }
            if ($publish && (! $page->published_at || ($page->kind === 'legal' && $changed))) {
                $page->published_at = now();
            }
            $page->save();

            if ($page->kind === 'legal' && $publish) {
                $snapshot = LegalVersion::firstOrNew(['page_id' => $page->id, 'version' => $page->version]);
                $snapshot->fill(['title' => $page->title, 'body' => $page->body, 'published_by' => $by->id, 'published_at' => $page->published_at]);
                if (filled($data['note'] ?? null) || ! $snapshot->exists) {
                    $snapshot->note = $data['note'] ?? $snapshot->note;
                }
                $snapshot->save();
            }

            return $page;
        });
    }
}
