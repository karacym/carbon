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
        Schema::table('report_emission_sources', function (Blueprint $table) {
            // Referans belgesi ve tier bilgisi ekle
            $table->string('source_document', 255)->nullable()->after('emission_factor_year');
            $table->integer('tier')->default(3)->after('source_document');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_emission_sources', function (Blueprint $table) {
            $table->dropColumn(['source_document', 'tier']);
        });
    }
};
