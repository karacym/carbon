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
        Schema::table('verifications', function (Blueprint $table) {
            // Doğrulama Türü
            $table->enum('verification_type', [
                'desktop_review', // Uzaktan Belge İncelemesi
                'site_visit', // Yerinde Denetim
                'additional_docs_required', // Ek Belge Gerekli
                'rejected' // Reddedildi
            ])->default('desktop_review')->after('status');
            
            // Yerinde Denetim Bilgileri
            $table->boolean('site_visit_required')->default(false)->after('verification_type');
            $table->enum('site_visit_status', [
                'not_required', // Gerekli değil
                'requested', // Talep edildi
                'scheduled', // Planlandı
                'completed', // Tamamlandı
                'cancelled' // İptal edildi
            ])->default('not_required')->after('site_visit_required');
            $table->date('site_visit_scheduled_date')->nullable()->after('site_visit_status');
            $table->date('site_visit_completed_date')->nullable()->after('site_visit_scheduled_date');
            $table->text('site_visit_notes')->nullable()->after('site_visit_completed_date'); // Denetim notları
            $table->string('site_visit_report_path')->nullable()->after('site_visit_notes'); // Denetim raporu PDF
            $table->enum('site_visit_requested_by', ['verifier', 'company'])->nullable()->after('site_visit_report_path');
            
            // Ek Belge Talebi
            $table->text('additional_documents_requested')->nullable()->after('site_visit_requested_by'); // İstenen belgeler listesi
            $table->date('additional_documents_deadline')->nullable()->after('additional_documents_requested'); // Teslim süresi
            $table->boolean('additional_documents_received')->default(false)->after('additional_documents_deadline');
            
            // Risk Skoru
            $table->integer('report_risk_score')->default(0)->after('additional_documents_received'); // Raporun genel risk skoru
            $table->json('report_risk_details')->nullable()->after('report_risk_score'); // Risk detayları
            
            // Doğrulama Süreci Zaman Damgaları
            $table->timestamp('desktop_review_completed_at')->nullable()->after('report_risk_details');
            $table->timestamp('documents_reviewed_at')->nullable()->after('desktop_review_completed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verifications', function (Blueprint $table) {
            $table->dropColumn([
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
            ]);
        });
    }
};
