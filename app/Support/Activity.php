<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class Activity
{
    public static function log(string $event, string $description, ?Model $subject = null, array $properties = [], ?int $companyId = null, ?int $userId = null): void
    {
        $user = auth()->user();

        try {
            ActivityLog::create([
                'user_id' => $userId ?? $user?->id,
                'company_id' => $companyId ?? $subject?->getAttribute('company_id') ?? $user?->company_id,
                'event' => $event,
                'description' => $description,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
