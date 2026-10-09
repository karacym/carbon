<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'company_id',
        'event',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function subject()
    {
        return $this->morphTo();
    }

    public function icon(): string
    {
        return match (true) {
            str_starts_with($this->event, 'auth.') => 'log-in',
            str_starts_with($this->event, 'emission.') => 'flame',
            str_starts_with($this->event, 'report.') => 'file-text',
            str_starts_with($this->event, 'verification.') => 'badge-check',
            str_starts_with($this->event, 'company.') => 'building-2',
            str_starts_with($this->event, 'user.') => 'user',
            str_starts_with($this->event, 'lead.') => 'inbox',
            str_starts_with($this->event, 'settings.') => 'settings',
            default => 'activity',
        };
    }
}
