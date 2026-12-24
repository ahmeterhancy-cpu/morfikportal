<?php

namespace App\Services\Imports;

/** İçe aktarma sonucu: etiketli sayımlar ve notlar (önizleme dosyasına JSON olarak yazılır). */
final class ImportResult
{
    /** @var array<string, int> etiket => sayı */
    public array $lines = [];

    /** @var list<string> */
    public array $notes = [];

    public int $skipped = 0;

    public function add(string $label, int $n = 1): void
    {
        $this->lines[$label] = ($this->lines[$label] ?? 0) + $n;
    }

    public function note(string $text): void
    {
        if (count($this->notes) < 100) {
            $this->notes[] = $text;
        }
    }

    public function toArray(): array
    {
        return ['lines' => array_filter($this->lines), 'notes' => $this->notes, 'skipped' => $this->skipped];
    }

    public static function fromArray(array $data): self
    {
        $r = new self;
        $r->lines = (array) ($data['lines'] ?? []);
        $r->notes = array_values((array) ($data['notes'] ?? []));
        $r->skipped = (int) ($data['skipped'] ?? 0);

        return $r;
    }
}
