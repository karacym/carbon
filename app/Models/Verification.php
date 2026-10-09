<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Verification extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'report_id',
        'verifier_id',
        'status',
        'notes',
        // Gelişmiş doğrulama alanları
        'verification_type',
        'site_visit_required',
        'site_visit_status',
        'site_visit_scheduled_date',
        'site_visit_completed_date',
        'site_visit_notes',
        'site_visit_report_path',
        'site_visit_requested_by',
        'additional_documents_requested',
        'additional_documents_deadline',
        'additional_documents_received',
        'report_risk_score',
        'report_risk_details',
        'desktop_review_completed_at',
        'documents_reviewed_at',
    ];
    
    protected $casts = [
        'site_visit_required' => 'boolean',
        'additional_documents_received' => 'boolean',
        'report_risk_details' => 'array',
        'site_visit_scheduled_date' => 'date',
        'site_visit_completed_date' => 'date',
        'additional_documents_deadline' => 'date',
        'desktop_review_completed_at' => 'datetime',
        'documents_reviewed_at' => 'datetime',
    ];

    /**
     * Get the report that the verification belongs to.
     */
    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * Get the verifier who performed the verification.
     */
    public function verifier()
    {
        return $this->belongsTo(User::class, 'verifier_id');
    }

    /**
     * Get the messages for this verification.
     */
    public function messages()
    {
        return $this->hasMany(VerificationMessage::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get unread messages count.
     */
    public function getUnreadMessagesCountAttribute(): int
    {
        return $this->messages()->where('is_read', false)->count();
    }

    /**
     * Check if verification is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if verification is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if verification is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Get status badge color.
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'green',
            'rejected' => 'red',
            'pending' => 'yellow',
            default => 'gray',
        };
    }

    /**
     * Get status label in Turkish.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'Onaylandı',
            'rejected' => 'Reddedildi',
            'pending' => 'Beklemede',
            default => 'Bilinmiyor',
        };
    }
}

