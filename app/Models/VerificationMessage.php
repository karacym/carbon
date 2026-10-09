<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerificationMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'verification_id',
        'sender_id',
        'sender_type',
        'message',
        'message_type',
        'attachments',
        'is_read',
        'read_at',
        'read_by',
        'emission_source_id',
    ];

    protected $casts = [
        'attachments' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    // İlişkiler
    public function verification()
    {
        return $this->belongsTo(Verification::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function reader()
    {
        return $this->belongsTo(User::class, 'read_by');
    }

    public function emissionSource()
    {
        return $this->belongsTo(EmissionSource::class);
    }

    // Yardımcı metodlar
    public function markAsRead(User $user)
    {
        $this->update([
            'is_read' => true,
            'read_at' => now(),
            'read_by' => $user->id,
        ]);
    }

    public function isFromVerifier(): bool
    {
        return $this->sender_type === 'verifier';
    }

    public function isFromCompany(): bool
    {
        return $this->sender_type === 'company';
    }
}
