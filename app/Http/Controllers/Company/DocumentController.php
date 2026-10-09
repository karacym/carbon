<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\EmissionSource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    /**
     * Belge yükle (emisyon kaynağına)
     */
    public function upload(Request $request, EmissionSource $emission)
    {
        // Sadece kendi şirketinin emisyon kaynağına belge yükleyebilir
        if ($emission->company_id !== $request->user()->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Bu emisyon kaynağına erişim yetkiniz yok.'
            ], 403);
        }

        $request->validate([
            'documents.*' => 'required|file|mimes:pdf,jpg,jpeg,png,xlsx,xls|max:10240', // 10MB max per file
            'document_type' => 'nullable|in:invoice,receipt,waybill,production_record,travel_form,waste_record,other',
            'document_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $uploadedFiles = [];
            
            // Mevcut belgeleri al
            $documents = $emission->supporting_documents ?? [];
            
            // Birden fazla dosya yükle
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $file) {
                    // Dosya adını oluştur: {company_id}_{emission_source_id}_{timestamp}_{original_name}
                    $fileName = $emission->company_id . '_' . 
                                $emission->id . '_' . 
                                time() . '_' . 
                                Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . 
                                '.' . 
                                $file->getClientOriginalExtension();

                    // Dosyayı storage/app/public/emission_documents klasörüne kaydet
                    $path = $file->storeAs('emission_documents', $fileName, 'public');

                    // Yeni belgeyi ekle
                    $newDocument = [
                        'path' => $path,
                        'name' => $file->getClientOriginalName(),
                        'type' => $request->document_type ?? 'other',
                        'size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                        'notes' => $request->document_notes,
                        'uploaded_at' => now()->toDateTimeString(),
                        'uploaded_by' => $request->user()->id,
                    ];
                    
                    $documents[] = $newDocument;
                    $uploadedFiles[] = $newDocument;
                }
            }

            // Güncelle
            $emission->update([
                'supporting_documents' => $documents,
                'primary_document_type' => $request->document_type ?? $emission->primary_document_type,
                'document_notes' => $request->document_notes ?? $emission->document_notes,
            ]);

            // 📚 Bu emission source snapshot'larda da varsa, onları da güncelle!
            \App\Models\ReportEmissionSource::where('emission_source_id', $emission->id)
                ->update([
                    'supporting_documents' => $documents,
                    'primary_document_type' => $request->document_type ?? $emission->primary_document_type,
                    'document_notes' => $request->document_notes ?? $emission->document_notes,
                ]);

            return response()->json([
                'success' => true,
                'message' => count($uploadedFiles) . ' belge başarıyla yüklendi!',
                'documents' => $uploadedFiles,
            ]);

        } catch (\Exception $e) {
            \Log::error('Document upload error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Belge yüklenirken hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Belgeyi indir
     */
    public function download(Request $request, EmissionSource $emission, $documentIndex)
    {
        $this->authorizeView($request, $emission);

        $documents = $emission->supporting_documents ?? [];

        if (!isset($documents[$documentIndex])) {
            abort(404, 'Belge bulunamadı.');
        }

        $document = $documents[$documentIndex];
        $path = storage_path('app/public/' . $document['path']);

        if (!file_exists($path)) {
            abort(404, 'Belge dosyası bulunamadı.');
        }

        return response()->download($path, $document['name'] ?? $document['original_name']);
    }

    /**
     * Belgeyi göster (inline preview)
     */
    public function show(Request $request, EmissionSource $emission, $documentIndex)
    {
        $this->authorizeView($request, $emission);

        $documents = $emission->supporting_documents ?? [];

        if (!isset($documents[$documentIndex])) {
            abort(404, 'Belge bulunamadı.');
        }

        $document = $documents[$documentIndex];
        $path = storage_path('app/public/' . $document['path']);

        if (!file_exists($path)) {
            abort(404, 'Belge dosyası bulunamadı.');
        }

        return response()->file($path, [
            'Content-Type' => $document['mime_type'] ?? $document['mime'] ?? 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($document['name'] ?? $document['original_name']) . '"'
        ]);
    }

    protected function authorizeView(Request $request, EmissionSource $emission): void
    {
        $user = $request->user();

        $allowed = match ($user->role) {
            'admin' => true,
            'verifier' => \App\Models\Verification::where('verifier_id', $user->id)
                ->whereHas('report', fn ($q) => $q->where('company_id', $emission->company_id))
                ->exists(),
            'company' => (int) $emission->company_id === (int) $user->company_id,
            default => false,
        };

        abort_unless($allowed, 403, 'Bu belgeye erişim yetkiniz yok.');
    }

    /**
     * Belgeyi sil
     */
    public function delete(Request $request, EmissionSource $emission, $documentIndex)
    {
        // Sadece kendi şirketinin belgelerini silebilir
        if ($emission->company_id !== $request->user()->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Bu belgeyi silme yetkiniz yok.'
            ], 403);
        }

        // Kilitli emisyon kaynağının belgeleri silinemez
        if ($emission->is_locked) {
            return response()->json([
                'success' => false,
                'message' => 'Bu emisyon kaynağı bir raporda kullanıldığı için belgeleri silinemez.'
            ], 403);
        }

        try {
            $documents = $emission->supporting_documents ?? [];

            if (!isset($documents[$documentIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Belge bulunamadı.'
                ], 404);
            }

            $document = $documents[$documentIndex];

            // Dosyayı fiziksel olarak sil
            if (Storage::disk('public')->exists($document['path'])) {
                Storage::disk('public')->delete($document['path']);
            }

            // Array'den çıkar
            unset($documents[$documentIndex]);
            $documents = array_values($documents); // Re-index

            // Güncelle
            $emission->update([
                'supporting_documents' => $documents,
            ]);

            // 📚 Bu emission source snapshot'larda da varsa, onları da güncelle!
            \App\Models\ReportEmissionSource::where('emission_source_id', $emission->id)
                ->update([
                    'supporting_documents' => $documents,
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Belge başarıyla silindi!',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Belge silinirken hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }
}
