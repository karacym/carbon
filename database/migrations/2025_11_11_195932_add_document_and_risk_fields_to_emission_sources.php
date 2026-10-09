<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('emission_sources', function (Blueprint $table) {
            // Belge Yükleme Alanları
            $table->json('supporting_documents')->nullable()->after('description'); // Birden fazla belge için
            $table->enum('primary_document_type', [
                'invoice', // Fatura
                'receipt', // Fiş
                'waybill', // İrsaliye
                'production_record', // Üretim kaydı
                'travel_form', // Seyahat formu
                'waste_record', // Atık kaydı
                'other' // Diğer
            ])->nullable()->after('supporting_documents');
            $table->text('document_notes')->nullable()->after('primary_document_type'); // Belge notları
            $table->boolean('documents_verified')->default(false)->after('document_notes'); // Verifier onayı
            $table->timestamp('documents_verified_at')->nullable()->after('documents_verified');
            $table->foreignId('documents_verified_by')->nullable()->constrained('users')->after('documents_verified_at');
            
            // Risk Skoru Alanları
            $table->integer('risk_score')->default(0)->after('documents_verified_by'); // 0-100
            $table->json('risk_details')->nullable()->after('risk_score'); // Risk faktörleri detayı
            $table->timestamp('risk_calculated_at')->nullable()->after('risk_details');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('emission_sources', function (Blueprint $table) {
            $table->dropColumn([
                'supporting_documents',
                'primary_document_type',
                'document_notes',
                'documents_verified',
                'documents_verified_at',
                'documents_verified_by',
                'risk_score',
                'risk_details',
                'risk_calculated_at',
            ]);
        });
    }
};
