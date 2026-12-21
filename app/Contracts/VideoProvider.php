<?php

namespace App\Contracts;

use App\Models\Lesson;

interface VideoProvider
{
    /** Ders videosunun gömülü oynatıcı adresi (süreli/imzalı olabilir). */
    public function embedUrl(Lesson $lesson): ?string;
}
