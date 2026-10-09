<?php

namespace App\Enums;

enum OrganizationSize: string
{
    case Micro = 'micro';
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';

    public function label(): string
    {
        return match ($this) {
            self::Micro => 'Mikro (1-9 çalışan)',
            self::Small => 'Küçük (10-49 çalışan)',
            self::Medium => 'Orta (50-249 çalışan)',
            self::Large => 'Büyük (250+ çalışan)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Micro => 'Mikro',
            self::Small => 'Küçük',
            self::Medium => 'Orta',
            self::Large => 'Büyük',
        };
    }

    public static function fromEmployeeCount(?int $count): ?self
    {
        return match (true) {
            $count === null => null,
            $count < 10 => self::Micro,
            $count < 50 => self::Small,
            $count < 250 => self::Medium,
            default => self::Large,
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
