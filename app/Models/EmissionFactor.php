<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmissionFactor extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'subcategory',
        'fuel_type',
        'gas_type',
        'unit',
        'iso_category',
        'scope3_category',
        'uncertainty',
        'factor',
        'co2_factor',
        'ch4_factor',
        'n2o_factor',
        'source_id',
        'source_year',
        'source', // Manuel kaynak adı (TÜİK 2023, IPCC 2023, vb.)
        'source_document',
        'source_url',
        'source_page',
        'source_table',
        'priority',
        'tier',
        'year', // Faktör yılı
        'valid_from',
        'valid_until',
        'is_active',
        'description',
        'calculation_method',
    ];

    protected $casts = [
        'factor' => 'decimal:6',
        'co2_factor' => 'decimal:6',
        'ch4_factor' => 'decimal:6',
        'n2o_factor' => 'decimal:6',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function source()
    {
        return $this->belongsTo(EmissionFactorSource::class, 'source_id');
    }

    public function emissionSources()
    {
        return $this->hasMany(EmissionSource::class);
    }

    public function reportEmissionSources()
    {
        return $this->hasMany(ReportEmissionSource::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                    ->where('valid_from', '<=', now())
                    ->where('valid_until', '>=', now());
    }

    public function scopeForCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByPriority($query)
    {
        return $query->orderBy('tier', 'asc')
                    ->orderBy('priority', 'asc')
                    ->orderBy('source_year', 'desc');
    }

    // Helper methods
    
    /**
     * Kategori bazlı Scope belirleme
     * Scope 1: Doğrudan emisyonlar (yakıt, doğalgaz)
     * Scope 2: Dolaylı emisyonlar (elektrik)
     * Scope 3: Diğer dolaylı emisyonlar (lojistik, hammadde)
     */
    public function getScope()
    {
        if ($this->iso_category && $iso = (config('ghg.iso_categories')[$this->iso_category] ?? null)) {
            return $iso['scope'];
        }

        if (stripos($this->category, 'Elektrik') !== false) {
            return 2;
        } elseif (stripos($this->category, 'Yakıt') !== false || stripos($this->category, 'Doğalgaz') !== false) {
            return 1;
        } else {
            return 3; // Lojistik, Hammadde, vs.
        }
    }
    
    /** ISO 14064-1 subcategory, explicit or inferred from the category name. */
    public function isoCategory(): string
    {
        if ($this->iso_category) {
            return $this->iso_category;
        }

        $name = mb_strtolower($this->category.' '.$this->subcategory);

        return match (true) {
            str_contains($name, 'elektrik') => '2.1',
            str_contains($name, 'doğalgaz') || str_contains($name, 'doğal gaz') => '1.1',
            str_contains($name, 'yakıt') => '1.2',
            str_contains($name, 'lojistik') || str_contains($name, 'taşıma') => '3.1',
            str_contains($name, 'seyahat') => '3.5',
            str_contains($name, 'atık') => '4.3',
            default => '4.1',
        };
    }

    public function getFullName()
    {
        $name = $this->category;
        if ($this->subcategory) {
            $name .= " - " . $this->subcategory;
        }
        return $name;
    }

    public function getSourceLabel()
    {
        $sourceModel = $this->source_id ? $this->getRelationValue('source') : null;

        if ($sourceModel) {
            return trim("{$sourceModel->source_name} {$this->source_year}");
        }

        if ($this->getAttribute('source')) {
            return $this->getAttribute('source');
        }
        
        // Hiçbiri yoksa year'ı göster
        return "Bilinmeyen Kaynak ({$this->year})";
    }

    public function getTierLabel()
    {
        $labels = [
            1 => 'Ülkeye Özel (En Doğru)',
            2 => 'Bölgesel',
            3 => 'Küresel Default',
        ];
        return $labels[$this->tier] ?? 'Bilinmiyor';
    }

    public function isExpiringSoon($days = 90)
    {
        return $this->valid_until && 
               $this->valid_until->diffInDays(now()) <= $days &&
               $this->valid_until->isFuture();
    }
}

