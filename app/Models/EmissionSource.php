<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmissionSource extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'facility_id',
        'year',
        'period_type', // annual, quarterly, monthly
        'period_value', // NULL, Q1-Q4, 1-12
        'scope',
        'iso_category',
        'scope3_category',
        'category',
        'subcategory',
        'description',
        'amount',
        'unit',
        'data_source',
        'activity_uncertainty',
        'factor_uncertainty',
        'gas_type',
        'calculation_inputs',
        'emission_factor',
        'total_emission',
        'month',
        'emission_factor_id',
        'custom_factor_source',
        'is_locked',
        'locked_at',
        'locked_by_report_id',
        'status', // draft, locked, verified
        // Belge alanları
        'supporting_documents', // JSON
        'primary_document_type',
        'document_notes',
        'document_request_count', // Talep anındaki belge sayısı
        'documents_verified',
        'documents_verified_at',
        'documents_verified_by',
        // Risk skoru alanları
        'risk_score',
        'risk_details', // JSON
        'risk_calculated_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'emission_factor' => 'decimal:6',
            'total_emission' => 'decimal:2',
            'activity_uncertainty' => 'float',
            'factor_uncertainty' => 'float',
            'calculation_inputs' => 'array',
            'is_locked' => 'boolean',
            'locked_at' => 'datetime',
            // Belge alanları
            'supporting_documents' => 'array', // JSON → array
            'documents_verified' => 'boolean',
            'documents_verified_at' => 'datetime',
            // Risk alanları
            'risk_details' => 'array', // JSON → array
            'risk_calculated_at' => 'datetime',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($emissionSource) {
            $emissionSource->total_emission = $emissionSource->amount * $emissionSource->emission_factor;

            if ($emissionSource->iso_category && $iso = (config('ghg.iso_categories')[$emissionSource->iso_category] ?? null)) {
                $emissionSource->scope = (string) $iso['scope'];
                if ($iso['scope'] !== 3) {
                    $emissionSource->scope3_category = null;
                }
            }
        });
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public function getNameAttribute(): string
    {
        return $this->subcategory && ! str_contains($this->category, $this->subcategory)
            ? "{$this->category} - {$this->subcategory}"
            : (string) $this->category;
    }

    /** Activity data uncertainty (±%, 95% CI). */
    public function activityUncertainty(): float
    {
        return $this->activity_uncertainty
            ?? config('ghg.data_sources.'.$this->data_source.'.uncertainty')
            ?? 5.0;
    }

    /** Emission factor uncertainty (±%, 95% CI). */
    public function factorUncertainty(): float
    {
        $factor = $this->emission_factor_id ? $this->emissionFactor : null;

        return $this->factor_uncertainty
            ?? ($factor?->uncertainty !== null ? (float) $factor->uncertainty : null)
            ?? config('ghg.factor_uncertainty_by_tier.'.($factor?->tier ?? 3))
            ?? 20.0;
    }

    /**
     * Emissions by gas in kg CO₂e: co2, ch4, n2o, hfc, pfc, sf6, nf3, other, unsplit.
     */
    public function gasSplit(): array
    {
        $total = (float) $this->amount * (float) $this->emission_factor;
        $split = array_fill_keys(['co2', 'ch4', 'n2o', 'hfc', 'pfc', 'sf6', 'nf3', 'other', 'unsplit'], 0.0);

        if ($this->gas_type) {
            $group = config('ghg.refrigerants.'.$this->gas_type.'.group', 'other');
            $split[$group === 'co2' ? 'co2' : $group] += $total;

            return $split;
        }

        $factor = $this->emission_factor_id ? $this->emissionFactor : null;
        if ($factor && (float) $factor->factor > 0 && abs((float) $factor->factor - (float) $this->emission_factor) < 1e-6) {
            $amount = (float) $this->amount;
            $split['co2'] = $amount * (float) $factor->co2_factor;
            $split['ch4'] = $amount * (float) $factor->ch4_factor;
            $split['n2o'] = $amount * (float) $factor->n2o_factor;
            $split['unsplit'] = max(0, $total - $split['co2'] - $split['ch4'] - $split['n2o']);

            return $split;
        }

        $split['unsplit'] = $total;

        return $split;
    }

    /**
     * Get the company that owns the emission source.
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the emission factor used.
     */
    public function emissionFactor()
    {
        return $this->belongsTo(EmissionFactor::class);
    }

    /**
     * Get the report that locked this emission source.
     */
    public function lockedByReport()
    {
        return $this->belongsTo(Report::class, 'locked_by_report_id');
    }

    /**
     * Check if this emission source can be edited.
     */
    public function canEdit(): bool
    {
        return !$this->is_locked;
    }

    /**
     * Get lock status message.
     */
    public function getLockStatusMessage(): ?string
    {
        if (!$this->is_locked) {
            return null;
        }

        $report = $this->lockedByReport;
        return $report 
            ? "Bu emisyon kaynağı {$report->report_code} numaralı raporda kullanıldığı için kilitlenmiştir."
            : "Bu emisyon kaynağı bir raporda kullanıldığı için kilitlenmiştir.";
    }

    /**
     * Get scope name in Turkish.
     */
    public function getScopeNameAttribute(): string
    {
        return match ($this->scope) {
            '1' => 'Kapsam 1 - Doğrudan Emisyonlar',
            '2' => 'Kapsam 2 - Dolaylı Enerji Emisyonları',
            '3' => 'Kapsam 3 - Diğer Dolaylı Emisyonlar',
            default => 'Bilinmeyen Kapsam',
        };
    }

    /**
     * Get period display name.
     */
    public function getPeriodDisplayAttribute(): string
    {
        if ($this->period_type === 'annual') {
            return 'Yıllık';
        }

        if ($this->period_type === 'quarterly') {
            return match ($this->period_value) {
                'Q1' => '1. Çeyrek (Ocak-Mart)',
                'Q2' => '2. Çeyrek (Nisan-Haziran)',
                'Q3' => '3. Çeyrek (Temmuz-Eylül)',
                'Q4' => '4. Çeyrek (Ekim-Aralık)',
                default => 'Çeyreklik',
            };
        }

        if ($this->period_type === 'monthly') {
            return match ($this->period_value) {
                '1' => 'Ocak',
                '2' => 'Şubat',
                '3' => 'Mart',
                '4' => 'Nisan',
                '5' => 'Mayıs',
                '6' => 'Haziran',
                '7' => 'Temmuz',
                '8' => 'Ağustos',
                '9' => 'Eylül',
                '10' => 'Ekim',
                '11' => 'Kasım',
                '12' => 'Aralık',
                default => 'Aylık',
            };
        }

        return 'Bilinmeyen';
    }

    /**
     * Scope: Filter by report period (hierarchical matching).
     * 
     * Mantık:
     * - Yıllık rapor → Tüm verileri al
     * - Çeyreklik rapor → O çeyrek + o çeyrekteki aylar + yıllık veriler
     * - Aylık rapor → O ay + o ayın olduğu çeyrek + yıllık veriler
     */
    public function scopeForReportPeriod($query, int $year, string $reportType, ?string $reportPeriod = null)
    {
        $query->where('year', $year);

        // Yıllık rapor - her şeyi al
        if ($reportType === 'annual') {
            return $query;
        }

        // Çeyreklik rapor
        if ($reportType === 'quarterly' && $reportPeriod) {
            // O çeyrekteki ayları hesapla
            $months = match ($reportPeriod) {
                'Q1' => ['1', '2', '3'],
                'Q2' => ['4', '5', '6'],
                'Q3' => ['7', '8', '9'],
                'Q4' => ['10', '11', '12'],
                default => [],
            };

            return $query->where(function ($q) use ($reportPeriod, $months) {
                $q->where('period_type', 'annual') // Yıllık veriler dahil
                  ->orWhere(function ($q2) use ($reportPeriod) {
                      $q2->where('period_type', 'quarterly')
                         ->where('period_value', $reportPeriod); // O çeyrek
                  })
                  ->orWhere(function ($q2) use ($months) {
                      $q2->where('period_type', 'monthly')
                         ->whereIn('period_value', $months); // O çeyrekteki aylar
                  });
            });
        }

        // Aylık rapor
        if ($reportType === 'monthly' && $reportPeriod) {
            // Bu ayın hangi çeyrekte olduğunu bul
            $month = (int)$reportPeriod;
            $quarter = 'Q' . ceil($month / 3);

            return $query->where(function ($q) use ($reportPeriod, $quarter) {
                $q->where('period_type', 'annual') // Yıllık veriler dahil
                  ->orWhere(function ($q2) use ($quarter) {
                      $q2->where('period_type', 'quarterly')
                         ->where('period_value', $quarter); // O çeyrek
                  })
                  ->orWhere(function ($q2) use ($reportPeriod) {
                      $q2->where('period_type', 'monthly')
                         ->where('period_value', $reportPeriod); // O ay
                  });
            });
        }

        return $query;
    }

    /**
     * Scope: Filter sources that can be edited (not locked).
     */
    public function scopeEditable($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope: Filter locked sources.
     */
    public function scopeLocked($query)
    {
        return $query->whereIn('status', ['locked', 'verified']);
    }

    /**
     * Check if source is editable based on status.
     */
    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Lock this emission source for a report.
     */
    public function lockForReport(int $reportId): void
    {
        $this->update([
            'is_locked' => true,
            'locked_at' => now(),
            'locked_by_report_id' => $reportId,
            'status' => 'locked',
        ]);
    }

    /**
     * Get status badge color.
     */
    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'bg-gray-100 text-gray-800',
            'locked' => 'bg-blue-100 text-blue-800',
            'verified' => 'bg-green-100 text-green-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    /**
     * Get status display name.
     */
    public function getStatusDisplayAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Taslak',
            'locked' => 'Kilitli',
            'verified' => 'Doğrulanmış',
            default => 'Bilinmeyen',
        };
    }
}

