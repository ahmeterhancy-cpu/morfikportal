<?php

namespace App\Services\Content;

use App\Models\HomeBlock;
use App\Support\ImageUpload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Ana sayfa hero slaytları: home_blocks (type=hero).settings.slides dizisinde tutulur.
 * Her slayt kalıcı `id` alır (eski kayıtlarda ilk düzenlemede verilir); sıra = dizideki sıra.
 * Slayt alanları: id, eyebrow, title, text, cta_label, cta_url, image, image_alt, feature, active, starts_at, ends_at.
 */
final class HeroSlides
{
    public const MAX = 8;

    public static function block(): HomeBlock
    {
        return HomeBlock::firstOrCreate(['type' => 'hero'], ['title' => __('Öne çıkanlar'), 'settings' => ['slides' => []], 'is_active' => true, 'sort_order' => 0]);
    }

    /** @return list<array> kimliği olan slaytlar */
    public static function all(HomeBlock $block): array
    {
        $slides = array_values((array) ($block->settings['slides'] ?? []));
        $dirty = false;
        foreach ($slides as &$slide) {
            if (empty($slide['id'])) {
                $slide['id'] = Str::lower(Str::random(8));
                $dirty = true;
            }
        }
        unset($slide);
        if ($dirty) {
            self::save($block, $slides);
        }

        return $slides;
    }

    public static function add(HomeBlock $block, array $data, $image = null): void
    {
        $slides = self::all($block);
        $data['id'] = Str::lower(Str::random(8));
        $data['image'] = $image ? ImageUpload::store($image, 'slides', 2000) : null;
        $slides[] = $data;
        self::save($block, $slides);
    }

    public static function update(HomeBlock $block, string $id, array $data, $image = null, bool $removeImage = false): bool
    {
        $slides = self::all($block);
        foreach ($slides as &$slide) {
            if ($slide['id'] === $id) {
                $old = $slide['image'] ?? null;
                $slide = array_merge($slide, $data);
                if ($image) {
                    ImageUpload::delete($old);
                    $slide['image'] = ImageUpload::store($image, 'slides', 2000);
                } elseif ($removeImage) {
                    ImageUpload::delete($old);
                    $slide['image'] = null;
                }
                unset($slide);
                self::save($block, $slides);

                return true;
            }
        }

        return false;
    }

    public static function remove(HomeBlock $block, string $id): bool
    {
        $slides = self::all($block);
        $keep = array_values(array_filter($slides, fn ($s) => $s['id'] !== $id));
        if (count($keep) === count($slides)) {
            return false;
        }
        foreach ($slides as $s) {
            if ($s['id'] === $id) {
                ImageUpload::delete($s['image'] ?? null);
            }
        }
        self::save($block, $keep);

        return true;
    }

    public static function move(HomeBlock $block, string $id, int $dir): void
    {
        $slides = self::all($block);
        $i = array_search($id, array_column($slides, 'id'), true);
        $j = $i === false ? false : $i + $dir;
        if ($i !== false && isset($slides[$j])) {
            [$slides[$i], $slides[$j]] = [$slides[$j], $slides[$i]];
            self::save($block, $slides);
        }
    }

    /** Sitede gösterilecek slaytlar: dolu başlık, açık, tarih aralığında, modülü açık. */
    public static function visible(array $slides): array
    {
        $now = now();

        return array_values(array_filter($slides, fn ($s) => filled($s['title'] ?? null)
            && ($s['active'] ?? true)
            && (empty($s['feature']) || feature($s['feature']))
            && (empty($s['starts_at']) || Carbon::parse($s['starts_at'])->lte($now))
            && (empty($s['ends_at']) || Carbon::parse($s['ends_at'])->gt($now))));
    }

    /** "Yayında", "Planlı", "Süresi doldu", "Kapalı" */
    public static function state(array $s): string
    {
        return match (true) {
            ! ($s['active'] ?? true) => __('Kapalı'),
            ! empty($s['ends_at']) && Carbon::parse($s['ends_at'])->lte(now()) => __('Süresi doldu'),
            ! empty($s['starts_at']) && Carbon::parse($s['starts_at'])->gt(now()) => __('Planlı'),
            default => __('Yayında'),
        };
    }

    private static function save(HomeBlock $block, array $slides): void
    {
        $settings = (array) ($block->settings ?? []);
        $settings['slides'] = array_values($slides);
        $block->settings = $settings;
        $block->save();
    }
}
