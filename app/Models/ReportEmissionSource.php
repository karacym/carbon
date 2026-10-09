<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportEmissionSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'emission_source_id',
        'emission_factor_id',
        'category',
        'facility_name',
        'iso_category',
        'scope3_category',
        'amount',
        'unit',
        'data_source',
        'activity_uncertainty',
        'factor_uncertainty',
        'gas_type',
        'gas_split',
        'emission_factor',
        'emission_factor_source',
        'emission_factor_year',
        'source_document', // 📚 Referans belgesi
        'tier', // 🎯 Tier seviyesi
        'total_emission',
        'scope',
        'calculation_method',
        'notes',
        // 📄 BELGE ALANLARI (Snapshot'ta da saklanacak)
        'supporting_documents', // JSON array
        'primary_document_type',
        'document_notes',
        'document_request_count', // ⚠️ Verifier'ın talep ettiği belge sayısı
        'documents_verified',
        'documents_verified_at',
        'documents_verified_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'emission_factor' => 'decimal:6',
        'total_emission' => 'decimal:2',
        'supporting_documents' => 'array', // JSON → Array
        'gas_split' => 'array',
        'activity_uncertainty' => 'float',
        'factor_uncertainty' => 'float',
        'documents_verified' => 'boolean',
        'documents_verified_at' => 'datetime',
    ];

    // Relationships
    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function originalEmissionSource()
    {
        return $this->belongsTo(EmissionSource::class, 'emission_source_id');
    }

    public function emissionFactor()
    {
        return $this->belongsTo(EmissionFactor::class);
    }

    // Scopes
    public function scopeByScope($query, $scope)
    {
        return $query->where('scope', $scope);
    }
}

