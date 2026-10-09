<?php

namespace App\Http\Controllers\Verifier;

use App\Http\Controllers\Controller;
use App\Models\Verification;
use App\Models\EmissionSource;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /**
     * Belge talep et
     */
    public function requestDocument(Request $request, Verification $verification)
    {
        $validated = $request->validate([
            'emission_source_id' => 'required|exists:emission_sources,id',
            'message' => 'required|string|max:1000',
            'deadline' => 'nullable|date|after:today',
        ]);

        abort_unless((int) $verification->verifier_id === (int) $request->user()->id, 403);
        abort_unless($verification->status === 'pending', 422, 'Sonuçlanmış doğrulamada belge talep edilemez.');

        $emissionSource = EmissionSource::findOrFail($validated['emission_source_id']);
        abort_unless((int) $emissionSource->company_id === (int) $verification->report->company_id, 403);

        $deadline = isset($validated['deadline'])
            ? \Illuminate\Support\Carbon::parse($validated['deadline'])->format('d.m.Y')
            : now()->addDays(7)->format('d.m.Y');

        // O ANKİ belge sayısını kaydet (talep öncesi)
        $currentDocCount = $emissionSource->supporting_documents ? count($emissionSource->supporting_documents) : 0;
        
        // Belge talebini document_notes'a ekle
        $existingNotes = $emissionSource->document_notes ?? '';
        $newRequest = "\n\n⚠️ BELGE TALEBİ (" . now()->format('d.m.Y H:i') . "):\n";
        $newRequest .= "Verifier: " . $request->user()->name . "\n";
        $newRequest .= "Talep: " . $validated['message'] . "\n";
        $newRequest .= "Son Tarih: " . $deadline . "\n";
        
        $emissionSource->update([
            'document_notes' => $existingNotes . $newRequest,
            'document_request_count' => $currentDocCount, // Talep anındaki belge sayısı
        ]);

        // 📚 Bu emission source snapshot'larda da varsa, onları da güncelle!
        \App\Models\ReportEmissionSource::where('emission_source_id', $emissionSource->id)
            ->update([
                'document_notes' => $existingNotes . $newRequest,
                'document_request_count' => $currentDocCount,
            ]);

        \App\Support\Activity::log(
            'verification.document_requested',
            "Belge talep edildi: {$emissionSource->category} ({$verification->report->report_code})",
            $emissionSource,
            [],
            $emissionSource->company_id,
        );

        return response()->json([
            'success' => true,
            'message' => 'Belge talebi başarıyla gönderildi.',
        ]);
    }
}
