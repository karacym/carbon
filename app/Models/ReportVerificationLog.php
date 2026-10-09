<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportVerificationLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['report_id', 'method', 'ip_address', 'user_agent'];

    public function report()
    {
        return $this->belongsTo(Report::class);
    }
}
