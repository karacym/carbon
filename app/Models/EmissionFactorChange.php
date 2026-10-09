<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmissionFactorChange extends Model
{
    use HasFactory;

    protected $fillable = [
        'import_id',
        'factor_id',
        'change_type',
        'old_value',
        'new_value',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
    ];

    public function import()
    {
        return $this->belongsTo(EmissionFactorImport::class, 'import_id');
    }

    public function factor()
    {
        return $this->belongsTo(EmissionFactor::class, 'factor_id');
    }
}
