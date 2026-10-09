<?php

namespace App\Enums;

enum OrganizationStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Deneme',
            self::Active => 'Aktif',
            self::Suspended => 'Askıda',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Trial => 'badge-amber',
            self::Active => 'badge-green',
            self::Suspended => 'badge-red',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
