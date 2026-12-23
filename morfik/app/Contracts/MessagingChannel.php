<?php

namespace App\Contracts;

interface MessagingChannel
{
    /**
     * Onaylı şablonla mesaj gönderir.
     *
     * @param  list<string>  $params  şablon gövde değişkenleri sırayla
     */
    public function sendTemplate(string $to, string $template, array $params = []): bool;
}
