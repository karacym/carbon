<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmissionFactorImport extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_id',
        'status',
        'total_factors',
        'new_factors',
        'updated_factors',
        'admin_id',
        'approved_at',
        'notes',
        'preview_data',
    ];

    protected $casts = [
        'preview_data' => 'array',
        'approved_at' => 'datetime',
    ];

    public function source()
    {
        return $this->belongsTo(EmissionFactorSource::class, 'source_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function changes()
    {
        return $this->hasMany(EmissionFactorChange::class, 'import_id');
    }
}
