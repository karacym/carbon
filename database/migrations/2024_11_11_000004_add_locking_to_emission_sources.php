<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('emission_sources', function (Blueprint $table) {
            // Year kolonunu ekle (eğer yoksa)
            if (!Schema::hasColumn('emission_sources', 'year')) {
                $table->integer('year')->default(2024)->after('company_id');
            }
            
            // Aylık takip için
            if (!Schema::hasColumn('emission_sources', 'month')) {
                $table->integer('month')->nullable()->after('year')->comment('1-12 arası ay numarası');
            }
            
            // Kilitleme mekanizması (kolon kontrolü ile)
            if (!Schema::hasColumn('emission_sources', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('total_emission');
            }
            if (!Schema::hasColumn('emission_sources', 'locked_at')) {
                $table->timestamp('locked_at')->nullable()->after('is_locked');
            }
            if (!Schema::hasColumn('emission_sources', 'locked_by_report_id')) {
                $table->foreignId('locked_by_report_id')->nullable()->constrained('reports')->onDelete('set null')->after('locked_at');
            }
            
            // Faktör ilişkisi
            if (!Schema::hasColumn('emission_sources', 'emission_factor_id')) {
                $table->foreignId('emission_factor_id')->nullable()->constrained('emission_factors')->onDelete('set null')->after('locked_by_report_id');
            }
        });
    }

    public function down()
    {
        Schema::table('emission_sources', function (Blueprint $table) {
            $table->dropForeign(['locked_by_report_id']);
            $table->dropForeign(['emission_factor_id']);
            $table->dropColumn(['is_locked', 'locked_at', 'locked_by_report_id', 'month', 'emission_factor_id']);
        });
    }
};

