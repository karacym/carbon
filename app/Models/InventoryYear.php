<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-year inventory settings: materiality threshold, category exclusions,
 * on-site generation / renewable certificates and intensity denominators.
 *
 * energy: {solar_generated_kwh, solar_self_consumed_kwh, grid_export_kwh, residual_mix_factor,
 *          certificates: [{type, kwh, reference}]}
 * category_notes: {"3.4": {"status": "excluded|not_applicable|no_data", "reason": "..."}}
 * intensity_metrics: [{name, unit, value}]
 */
class InventoryYear extends Model
{
    public const EXCLUSION_STATUSES = ['not_applicable', 'excluded', 'no_data'];

    protected $fillable = [
        'company_id', 'year', 'materiality_threshold', 'category_notes', 'energy',
        'intensity_metrics', 'change_explanation', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'materiality_threshold' => 'float',
            'category_notes' => 'array',
            'energy' => 'array',
            'intensity_metrics' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public static function for(Company $company, int $year): self
    {
        return static::firstOrNew(
            ['company_id' => $company->id, 'year' => $year],
            ['materiality_threshold' => config('ghg.default_materiality_threshold')]
        );
    }

    public function toSnapshot(): array
    {
        return [
            'materiality_threshold' => (float) ($this->materiality_threshold ?? config('ghg.default_materiality_threshold')),
            'category_notes' => $this->category_notes ?? [],
            'energy' => $this->energy ?? [],
            'intensity_metrics' => array_values($this->intensity_metrics ?? []),
            'change_explanation' => $this->change_explanation,
            'notes' => $this->notes,
        ];
    }
}
