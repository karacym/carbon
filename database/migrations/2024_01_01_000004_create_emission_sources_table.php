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
        Schema::create('emission_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->enum('scope', ['1', '2', '3']);
            $table->string('category');
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('unit'); // kWh, L, m³, kg, etc.
            $table->decimal('emission_factor', 10, 6); // CO2e per unit
            $table->decimal('total_emission', 15, 2); // calculated CO2e
            $table->timestamps();

            $table->index(['company_id', 'scope']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emission_sources');
    }
};

