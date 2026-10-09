<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmissionFactorSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_name',
        'source_url',
        'check_frequency',
        'last_checked',
        'last_update_found',
        'is_active',
        'priority',
        'description',
    ];

    protected $casts = [
        'last_checked' => 'datetime',
        'last_update_found' => 'date',
        'is_active' => 'boolean',
    ];

    public function imports()
    {
        return $this->hasMany(EmissionFactorImport::class, 'source_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

