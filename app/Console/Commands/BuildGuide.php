<?php

namespace App\Console\Commands;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** docs/kilavuz/yonetim-kilavuzu.md → PDF (dompdf). Yerelde çalıştırılır, çıktı repoda saklanır. */
class BuildGuide extends Command
{
    protected $signature = 'morfik:kilavuz';

    protected $description = 'Yönetim kılavuzunu PDF olarak üretir (docs/kilavuz/yonetim-kilavuzu.pdf)';

    public function handle(): int
    {
        $md = base_path('docs/kilavuz/yonetim-kilavuzu.md');
        $html = Str::markdown((string) file_get_contents($md));
        $css = "body{font-family:'DejaVu Sans',sans-serif;font-size:10.5px;line-height:1.55;color:#14181f}h1{font-size:22px;color:#1f4d43}h2{font-size:15px;color:#1f4d43;border-bottom:1px solid #c7ccd4;padding-bottom:3px;margin-top:20px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #c7ccd4;padding:4px 6px;text-align:left}th{background:#eaf1ee}code{background:#f4f5f7;padding:0 3px}blockquote{border-left:3px solid #a4501a;margin:8px 0;padding-left:10px;color:#596270}";
        $pdf = Pdf::loadHTML('<html><head><meta charset="utf-8"><style>'.$css.'</style></head><body>'.$html.'</body></html>')->setPaper('a4');
        file_put_contents(base_path('docs/kilavuz/yonetim-kilavuzu.pdf'), $pdf->output());

        $this->info('docs/kilavuz/yonetim-kilavuzu.pdf üretildi.');

        return self::SUCCESS;
    }
}
