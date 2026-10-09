<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('report_emission_sources', function (Blueprint $table) {
            $table->id();
            
            // İlişkiler
            $table->foreignId('report_id')->constrained()->onDelete('cascade');
            $table->foreignId('emission_source_id')->nullable()->constrained('emission_sources')->onDelete('set null');
            $table->foreignId('emission_factor_id')->nullable()->constrained('emission_factors')->onDelete('set null');
            
            // Snapshot verileri (raporun oluşturulduğu andaki değerler)
            $table->string('category');
            $table->decimal('amount', 15, 2);
            $table->string('unit', 50);
            $table->decimal('emission_factor', 10, 6); // Kullanılan faktör
            $table->string('emission_factor_source', 100)->nullable(); // ETKB 2022, IPCC 2023, vb.
            $table->integer('emission_factor_year')->nullable();
            $table->decimal('total_emission', 15, 2); // Hesaplanan emisyon (snapshot)
            
            // Scope bilgisi
            $table->integer('scope')->nullable(); // 1, 2, 3
            
            // Metodoloji
            $table->text('calculation_method')->nullable();
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['report_id', 'scope']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('report_emission_sources');
    }
};

