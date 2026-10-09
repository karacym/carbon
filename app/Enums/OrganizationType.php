<?php

namespace App\Enums;

enum OrganizationType: string
{
    case Corporate = 'corporate';
    case Sme = 'sme';
    case Public = 'public';
    case Municipality = 'municipality';
    case University = 'university';
    case Ngo = 'ngo';

    public function label(): string
    {
        return match ($this) {
            self::Corporate => 'Özel Sektör / Kurumsal',
            self::Sme => 'KOBİ',
            self::Public => 'Kamu Kurumu',
            self::Municipality => 'Belediye / Yerel Yönetim',
            self::University => 'Üniversite / Eğitim Kurumu',
            self::Ngo => 'STK / Vakıf',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Corporate => 'Kurumsal',
            self::Sme => 'KOBİ',
            self::Public => 'Kamu',
            self::Municipality => 'Belediye',
            self::University => 'Üniversite',
            self::Ngo => 'STK',
        };
    }

    public function isPublicSector(): bool
    {
        return in_array($this, [self::Public, self::Municipality, self::University], true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
