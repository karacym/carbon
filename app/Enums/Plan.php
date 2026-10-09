<?php

namespace App\Enums;

enum Plan: string
{
    case Starter = 'starter';
    case Professional = 'professional';
    case Enterprise = 'enterprise';
    case PublicSector = 'public_sector';

    public function label(): string
    {
        return match ($this) {
            self::Starter => 'Başlangıç',
            self::Professional => 'Profesyonel',
            self::Enterprise => 'Kurumsal',
            self::PublicSector => 'Kamu',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Starter => 'badge-slate',
            self::Professional => 'badge-blue',
            self::Enterprise => 'badge-violet',
            self::PublicSector => 'badge-amber',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
