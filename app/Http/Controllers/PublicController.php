<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportVerificationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicController extends Controller
{
    public const CODE_PATTERN = '/^CFP-\d{4}-(?:(?:Q[1-4]|0[1-9]|1[0-2])-)?[A-Z0-9]{8}$/';

    public function verify()
    {
        return view('public.verify');
    }

    public function verifyCheck(Request $request)
    {
        $method = $request->input('method', 'code');

        if ($method === 'hash') {
            $request->merge(['hash' => Str::lower(trim((string) $request->input('hash')))]);
            $request->validate([
                'hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            ], [
                'hash.regex' => 'Geçersiz imza formatı. 64 karakterlik onaltılık (hex) değer girilmelidir.',
            ]);

            return $this->verifyByHash($request->input('hash'));
        }

        $request->merge(['report_code' => Str::upper(trim((string) $request->input('report_code')))]);
        $request->validate([
            'report_code' => ['required', 'string', 'regex:'.self::CODE_PATTERN],
        ], [
            'report_code.regex' => 'Geçersiz rapor kodu formatı. Örnek: CFP-2026-ABC12345',
        ]);

        return redirect()->route('public.verify.code', $request->input('report_code'));
    }

    public function verifyByCode(string $code)
    {
        $code = Str::upper($code);

        $report = Report::where('report_code', $code)
            ->with(['company', 'verification.verifier'])
            ->first();

        return $this->result($report, 'code', ['code' => $code]);
    }

    protected function verifyByHash(string $hash)
    {
        $report = Report::where('hash_value', $hash)
            ->with(['company', 'verification.verifier'])
            ->first();

        return $this->result($report, 'hash', ['hash' => $hash]);
    }

    protected function result(?Report $report, string $method, array $context)
    {
        if (! $report) {
            return view('public.verify-result', ['status' => 'not_found'] + $context);
        }

        ReportVerificationLog::create([
            'report_id' => $report->id,
            'method' => $method,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
        ]);

        $logs = $report->verificationLogs();

        return view('public.verify-result', [
            'status' => 'valid',
            'report' => $report,
            'totalVerifications' => $logs->count(),
            'firstVerified' => $report->verificationLogs()->oldest('created_at')->value('created_at'),
        ]);
    }
}
