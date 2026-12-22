<?php

namespace App\Enums;

enum ConsentType: string
{
    case Kvkk = 'kvkk';
    case AcikRiza = 'acik_riza';
    case Etk = 'etk';
    case CerezAnalitik = 'cerez_analitik';
    case CerezPazarlama = 'cerez_pazarlama';
    // Sipariş anında: dijital içeriğin hemen teslimi ve cayma hakkının sona ermesi onayı
    case DigitalContent = 'digital_content';

    public function label(): string
    {
        return match ($this) {
            self::DigitalContent => __('Dijital içerik teslimi (cayma hakkı)'),
            self::Kvkk => __('KVKK aydınlatma'),
            self::AcikRiza => __('Açık rıza'),
            self::Etk => __('Ticari elektronik ileti'),
            self::CerezAnalitik => __('Analitik çerezler'),
            self::CerezPazarlama => __('Pazarlama çerezleri'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
