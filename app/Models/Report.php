<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Report extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'report_code',
        'year',
        'report_type', // annual, quarterly, monthly
        'report_period', // NULL, Q1-Q4, 1-12
        'total_scope1',
        'total_scope2',
        'total_scope3',
        'total_emission',
        'pdf_path',
        'pdf_path_en',
        'hash_value',
        'verified_by',
        'verified_at',
        'version_number',
        'is_current_version',
        'data_period_start',
        'data_period_end',
        'snapshot_at',
        'inventory_snapshot',
        // Risk alanları
        'risk_score',
        'risk_level',
        'risk_details',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'total_scope1' => 'decimal:2',
            'total_scope2' => 'decimal:2',
            'total_scope3' => 'decimal:2',
            'total_emission' => 'decimal:2',
            'verified_at' => 'datetime',
            'is_current_version' => 'boolean',
            'data_period_start' => 'date',
            'data_period_end' => 'date',
            'snapshot_at' => 'datetime',
            'inventory_snapshot' => 'array',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($report) {
            if (empty($report->report_code)) {
                $report->report_code = self::generateReportCode();
            }
        });
    }

    /**
     * Generate a unique report code.
     */
    public static function generateReportCode(): string
    {
        do {
            $code = 'CFP-' . date('Y') . '-' . strtoupper(Str::random(8));
        } while (self::where('report_code', $code)->exists());

        return $code;
    }

    /**
     * Get the company that owns the report.
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the verification for the report.
     */
    public function verification()
    {
        return $this->hasOne(Verification::class);
    }

    /**
     * Get the verifier who verified this report.
     */
    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get the snapshot emissions for this report (DONDURULAN VERİLER).
     */
    public function snapshotEmissions()
    {
        return $this->hasMany(ReportEmissionSource::class);
    }

    public function verificationLogs()
    {
        return $this->hasMany(ReportVerificationLog::class);
    }

    public function statusKey(): string
    {
        if ($this->isVerified() || $this->verification?->status === 'approved') {
            return 'approved';
        }

        return match ($this->verification?->status) {
            'rejected' => 'rejected',
            'pending' => 'in_review',
            default => 'awaiting_assignment',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->statusKey()) {
            'approved' => 'Doğrulandı',
            'rejected' => 'Reddedildi',
            'in_review' => 'İncelemede',
            default => 'Atama Bekliyor',
        };
    }

    public function statusBadge(): string
    {
        return match ($this->statusKey()) {
            'approved' => 'badge-green',
            'rejected' => 'badge-red',
            'in_review' => 'badge-amber',
            default => 'badge-slate',
        };
    }

    /**
     * Get locked emission sources.
     */
    public function lockedEmissionSources()
    {
        return $this->hasMany(EmissionSource::class, 'locked_by_report_id');
    }

    /**
     * Check if report is verified.
     */
    public function isVerified(): bool
    {
        return !is_null($this->verified_by) && !is_null($this->verified_at);
    }

    /**
     * Get verification status.
     */
    public function getVerificationStatusAttribute(): string
    {
        if ($this->isVerified()) {
            return 'Onaylandı';
        }

        $verification = $this->verification;
        if ($verification) {
            return match ($verification->status) {
                'pending' => 'Beklemede',
                'rejected' => 'Reddedildi',
                default => 'Bilinmiyor',
            };
        }

        return 'Beklemede';
    }

    /**
     * Get report type display name.
     */
    public function getReportTypeDisplayAttribute(): string
    {
        if ($this->report_type === 'annual') {
            return 'Yıllık Rapor';
        }

        if ($this->report_type === 'quarterly') {
            return match ($this->report_period) {
                'Q1' => '1. Çeyrek Raporu (Ocak-Mart)',
                'Q2' => '2. Çeyrek Raporu (Nisan-Haziran)',
                'Q3' => '3. Çeyrek Raporu (Temmuz-Eylül)',
                'Q4' => '4. Çeyrek Raporu (Ekim-Aralık)',
                default => 'Çeyreklik Rapor',
            };
        }

        if ($this->report_type === 'monthly') {
            return match ($this->report_period) {
                '1' => 'Ocak Raporu',
                '2' => 'Şubat Raporu',
                '3' => 'Mart Raporu',
                '4' => 'Nisan Raporu',
                '5' => 'Mayıs Raporu',
                '6' => 'Haziran Raporu',
                '7' => 'Temmuz Raporu',
                '8' => 'Ağustos Raporu',
                '9' => 'Eylül Raporu',
                '10' => 'Ekim Raporu',
                '11' => 'Kasım Raporu',
                '12' => 'Aralık Raporu',
                default => 'Aylık Rapor',
            };
        }

        return 'Bilinmeyen Rapor Tipi';
    }

    /**
     * Get report period short name.
     */
    public function getReportPeriodShortAttribute(): string
    {
        if ($this->report_type === 'annual') {
            return $this->year;
        }

        if ($this->report_type === 'quarterly') {
            return $this->year . ' ' . $this->report_period;
        }

        if ($this->report_type === 'monthly') {
            $monthNames = [
                '1' => 'Oca', '2' => 'Şub', '3' => 'Mar', '4' => 'Nis',
                '5' => 'May', '6' => 'Haz', '7' => 'Tem', '8' => 'Ağu',
                '9' => 'Eyl', '10' => 'Eki', '11' => 'Kas', '12' => 'Ara',
            ];
            return $this->year . ' ' . ($monthNames[$this->report_period] ?? 'Bilinmeyen');
        }

        return $this->year;
    }

    /**
     * Get emission sources for this report period (HİYERARŞİK MANTIKLA).
     */
    public function getAvailableEmissionSources()
    {
        return EmissionSource::where('company_id', $this->company_id)
            ->forReportPeriod($this->year, $this->report_type, $this->report_period)
            ->orderBy('scope')
            ->orderBy('category')
            ->get();
    }

    /**
     * Check if there are any emission sources already used in other reports.
     */
    public function getConflictingSources()
    {
        $sources = $this->getAvailableEmissionSources();
        
        return $sources->filter(function ($source) {
            return $source->locked_by_report_id && $source->locked_by_report_id !== $this->id;
        });
    }

    /**
     * Generate report code with period info.
     */
    public static function generateReportCodeWithPeriod(?string $reportType = null, ?string $reportPeriod = null): string
    {
        do {
            $year = date('Y');
            $suffix = strtoupper(\Illuminate\Support\Str::random(8));
            
            // Periyot bilgisini ekle
            if ($reportType === 'quarterly' && $reportPeriod) {
                $code = "CFP-{$year}-{$reportPeriod}-{$suffix}";
            } elseif ($reportType === 'monthly' && $reportPeriod) {
                $month = str_pad($reportPeriod, 2, '0', STR_PAD_LEFT);
                $code = "CFP-{$year}-{$month}-{$suffix}";
            } else {
                $code = "CFP-{$year}-{$suffix}";
            }
        } while (self::where('report_code', $code)->exists());

        return $code;
    }
}

