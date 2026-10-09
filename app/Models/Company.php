<?php

namespace App\Models;

use App\Enums\OrganizationSize;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Plan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'legal_name',
        'organization_type',
        'size_segment',
        'sector',
        'nace_code',
        'employee_count',
        'annual_revenue',
        'tax_number',
        'tax_office',
        'address',
        'city',
        'district',
        'country',
        'contact_email',
        'phone',
        'website',
        'logo',
        'base_year',
        'reduction_target_percent',
        'target_year',
        'plan',
        'status',
        'subscription_ends_at',
        'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'employee_count' => 'integer',
            'annual_revenue' => 'decimal:2',
            'organization_type' => OrganizationType::class,
            'size_segment' => OrganizationSize::class,
            'plan' => Plan::class,
            'status' => OrganizationStatus::class,
            'base_year' => 'integer',
            'target_year' => 'integer',
            'reduction_target_percent' => 'decimal:2',
            'subscription_ends_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Company $company) {
            if (! $company->size_segment && $company->employee_count) {
                $company->size_segment = OrganizationSize::fromEmployeeCount($company->employee_count);
            }
        });
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function emissionSources()
    {
        return $this->hasMany(EmissionSource::class);
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function facilities()
    {
        return $this->hasMany(Facility::class);
    }

    public function inventoryYears()
    {
        return $this->hasMany(InventoryYear::class);
    }

    public function activities()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('legal_name', 'like', "%{$term}%")
                ->orWhere('contact_email', 'like', "%{$term}%")
                ->orWhere('tax_number', 'like', "%{$term}%")
                ->orWhere('city', 'like', "%{$term}%");
        });
    }

    public function isSuspended(): bool
    {
        return $this->status === OrganizationStatus::Suspended;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/u', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');
    }

    public function profileCompletion(): int
    {
        $fields = ['sector', 'employee_count', 'city', 'address', 'phone', 'tax_number', 'base_year', 'reduction_target_percent'];
        $filled = collect($fields)->filter(fn ($f) => filled($this->{$f}))->count();

        return (int) round($filled / count($fields) * 100);
    }

    public function getTotalEmissionsForYear(int $year): float
    {
        $report = $this->reports()->where('year', $year)->first();

        return $report ? $report->total_emission : 0;
    }
}
