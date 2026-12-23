<?php

namespace App\Services\Texts;

use Illuminate\Contracts\Translation\Loader;

/**
 * Çeviri yükleyicisini sarar: JSON metinlerine (`__('Metin')`) yöneticinin değiştirdiği değerleri ekler.
 * Anahtar = koddaki Türkçe metin; değişiklik yoksa __() anahtarın kendisini döndürür.
 */
class OverridingLoader implements Loader
{
    public function __construct(private readonly Loader $inner) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->inner->load($locale, $group, $namespace);

        if ($group === '*' && $namespace === '*') {
            return array_merge($lines, TextOverrides::all());
        }

        return $lines;
    }

    public function addNamespace($namespace, $hint)
    {
        $this->inner->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->inner->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->inner->namespaces();
    }
}
