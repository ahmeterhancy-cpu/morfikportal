<?php

namespace App\Services\Imports;

use App\Enums\ImportType;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Yüklenen dosyanın ayrıştırılmış hâli private diskte (storage/app/private/imports/{token}.json) bekler.
 * Jeton rastgele ve kullanıcıya bağlıdır; süresi dolanlar her yeni yüklemede temizlenir.
 */
final class ImportStore
{
    public const DIR = 'imports';

    public const TTL_HOURS = 6;

    public function put(ImportType $type, User $user, array $context, string $fileName, array $headers, array $rows): string
    {
        $this->prune();
        $token = Str::random(40);
        $this->write($token, [
            'type' => $type->value, 'user_id' => $user->id, 'context' => $context, 'file' => $fileName,
            'headers' => $headers, 'rows' => $rows, 'created_at' => now()->timestamp, 'result' => null,
        ]);

        return $token;
    }

    /** Başka kullanıcının veya süresi dolmuş jeton → null. */
    public function get(string $token, User $user): ?array
    {
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $token) || ! $this->disk()->exists($this->path($token))) {
            return null;
        }
        $data = json_decode((string) $this->disk()->get($this->path($token)), true);
        if (! is_array($data) || (int) ($data['user_id'] ?? 0) !== $user->id || ImportType::tryFrom((string) ($data['type'] ?? '')) === null) {
            return null;
        }
        if ((int) ($data['created_at'] ?? 0) < now()->subHours(self::TTL_HOURS)->timestamp) {
            $this->forget($token);

            return null;
        }

        return $data;
    }

    /** Aktarım sonrası: ham satırlar silinir, yalnız sonuç kalır (tekrar gönderim engeli). */
    public function complete(string $token, array $data, ImportResult $result): void
    {
        $data['rows'] = [];
        $data['result'] = $result->toArray();
        $this->write($token, $data);
    }

    public function forget(string $token): void
    {
        $this->disk()->delete($this->path($token));
    }

    public function prune(): void
    {
        $limit = now()->subHours(self::TTL_HOURS)->timestamp;
        foreach ($this->disk()->files(self::DIR) as $file) {
            if (str_ends_with($file, '.json') && $this->disk()->lastModified($file) < $limit) {
                $this->disk()->delete($file);
            }
        }
    }

    private function write(string $token, array $data): void
    {
        $this->disk()->put($this->path($token), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    private function path(string $token): string
    {
        return self::DIR.'/'.$token.'.json';
    }

    private function disk()
    {
        return Storage::disk('local');
    }
}
