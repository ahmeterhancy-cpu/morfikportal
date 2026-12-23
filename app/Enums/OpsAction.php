<?php

namespace App\Enums;

/**
 * Ops uç noktasında izin verilen eylemlerin sabit listesi.
 */
enum OpsAction: string
{
    case Migrate = 'migrate';
    case Optimize = 'optimize';
    case OptimizeClear = 'optimize-clear';
    case QueueRestart = 'queue-restart';
    case SeedRequired = 'seed-required';
    case Down = 'down';
    case Up = 'up';
    case MakeAdmin = 'make-admin';
    case Health = 'health';
    /** Bakım modunda içerik önizlemesi için demo katalog; hesaplar rastgele parolalı (LiveDemoSeeder). */
    case SeedDemo = 'seed-demo';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Çalıştırılacak Artisan komutu ve parametreleri. Health komut çalıştırmaz.
     *
     * @return array{0: string, 1: array<string, mixed>}|null
     */
    public function command(): ?array
    {
        return match ($this) {
            self::Migrate => ['migrate', ['--force' => true]],
            self::Optimize => ['optimize', []],
            self::OptimizeClear => ['optimize:clear', []],
            self::QueueRestart => ['queue:restart', []],
            self::SeedRequired => ['db:seed', ['--class' => \Database\Seeders\ProductionSeeder::class, '--force' => true]],
            self::Down => ['down', ['--retry' => 60] + (filled(config('morfik.ops.maintenance_secret')) ? ['--secret' => config('morfik.ops.maintenance_secret')] : [])],
            self::Up => ['up', []],
            self::MakeAdmin => ['morfik:make-admin', []],
            self::SeedDemo => ['db:seed', ['--class' => \Database\Seeders\LiveDemoSeeder::class, '--force' => true]],
            self::Health => null,
        };
    }
}
