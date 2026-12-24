<?php

namespace App\Services\Imports;

use App\Enums\ImportRowStatus;

/** Önizlemede bir veri satırı: eşlenmiş değerler, durum, hata/uyarılar ve yazma planı. */
final class ImportRow
{
    public ImportRowStatus $status = ImportRowStatus::New;

    /** @var list<string> */
    public array $errors = [];

    /** @var list<string> */
    public array $warnings = [];

    /** @var array<string, string|null> önizleme tablosu hücreleri */
    public array $cells = [];

    /** @var array<string, mixed> yazma aşaması için çözülmüş veri */
    public array $plan = [];

    /**
     * @param  array<string, string>  $values  kanonik sütun => değer
     * @param  list<string>  $raw  dosyadaki ham hücreler (hatalı satır indirmesi için)
     */
    public function __construct(public int $line, public array $values, public array $raw = []) {}

    public function get(string $key): string
    {
        return trim((string) ($this->values[$key] ?? ''));
    }

    public function filled(string $key): bool
    {
        return $this->get($key) !== '';
    }

    public function fail(string $message): void
    {
        if (! in_array($message, $this->errors, true)) {
            $this->errors[] = $message;
        }
    }

    public function warn(string $message): void
    {
        if (! in_array($message, $this->warnings, true)) {
            $this->warnings[] = $message;
        }
    }

    public function ok(): bool
    {
        return $this->errors === [];
    }

    public function state(): ImportRowStatus
    {
        return $this->ok() ? $this->status : ImportRowStatus::Error;
    }
}
