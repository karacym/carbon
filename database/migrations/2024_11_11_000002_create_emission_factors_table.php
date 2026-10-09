<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('emission_factors', function (Blueprint $table) {
            $table->id();
            
            // Kategori bilgileri
            $table->string('category', 100); // Elektrik, Doğalgaz, Yakıt, vb.
            $table->string('subcategory', 100)->nullable(); // Dağıtım, İletim, vb.
            $table->string('fuel_type', 100)->nullable(); // Diesel, Benzin, vb.
            $table->string('unit', 50); // kWh, m³, litre, kg, ton-km
            
            // Faktör değerleri (kg CO2e)
            $table->decimal('factor', 15, 6); // Ana CO₂e faktörü (max: 999999999.999999)
            $table->decimal('co2_factor', 15, 6)->nullable(); // Ayrı CO₂ (max: 999999999.999999)
            $table->decimal('ch4_factor', 15, 6)->nullable(); // Ayrı CH₄ (max: 999999999.999999)
            $table->decimal('n2o_factor', 15, 6)->nullable(); // Ayrı N₂O (max: 999999999.999999)
            
            // Kaynak bilgileri (GÜVENİLİRLİK İÇİN ÇOK ÖNEMLİ!)
            $table->foreignId('source_id')->nullable()->constrained('emission_factor_sources');
            $table->integer('source_year')->nullable(); // 2022, 2023, 2024
            $table->string('source', 255)->nullable(); // Manuel kaynak adı (eğer source_id yoksa)
            $table->string('source_document', 255)->nullable();
            $table->text('source_url')->nullable();
            $table->string('source_page', 100)->nullable();
            $table->string('source_table', 100)->nullable();
            
            // Kullanım önceliği
            $table->integer('priority')->default(1); // Aynı kategori için hangi kaynak önce?
            $table->integer('tier')->default(3); // 1=ülkeye özel, 2=bölgesel, 3=global
            
            // Geçerlilik
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            
            // Açıklama ve metodoloji
            $table->text('description')->nullable();
            $table->text('calculation_method')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['category', 'is_active']);
            $table->index(['category', 'subcategory', 'priority']);
            $table->unique(['category', 'subcategory', 'source_year', 'source_id'], 'unique_factor');
        });
    }

    public function down()
    {
        Schema::dropIfExists('emission_factors');
    }
};

