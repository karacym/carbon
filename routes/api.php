<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    // Public verification API
    Route::get('/verify/{code}', function ($code) {
        $report = \App\Models\Report::where('report_code', $code)->first();

        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'Rapor bulunamadı.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'report_code' => $report->report_code,
                'company_name' => $report->company->name,
                'year' => $report->year,
                'total_emission' => $report->total_emission,
                'verified' => $report->isVerified(),
                'verified_at' => $report->verified_at,
                'hash' => $report->hash_value,
            ],
        ]);
    });
});

