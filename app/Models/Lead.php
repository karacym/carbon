<?php

namespace App\Models;

use App\Enums\OrganizationSize;
use App\Enums\OrganizationType;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    public const STATUSES = [
        'new' => 'Yeni',
        'contacted' => 'İletişime Geçildi',
        'qualified' => 'Nitelikli',
        'won' => 'Kazanıldı',
        'lost' => 'Kaybedildi',
    ];

    public const INTERESTS = [
        'demo' => 'Demo talebi',
        'quote' => 'Fiyat teklifi',
        'public_sector' => 'Kamu çözümleri',
        'partnership' => 'İş ortaklığı',
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'organization',
        'organization_type',
        'size_segment',
        'interest',
        'message',
        'status',
        'notes',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'organization_type' => OrganizationType::class,
            'size_segment' => OrganizationSize::class,
        ];
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'new' => 'badge-blue',
            'contacted' => 'badge-amber',
            'qualified' => 'badge-violet',
            'won' => 'badge-green',
            'lost' => 'badge-slate',
            default => 'badge-slate',
        };
    }

    public function interestLabel(): string
    {
        return self::INTERESTS[$this->interest] ?? $this->interest;
    }
}
