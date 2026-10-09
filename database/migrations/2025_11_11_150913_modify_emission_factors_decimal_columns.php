<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('emission_factors', function (Blueprint $table) {
            $table->decimal('factor', 15, 6)->change();
            $table->decimal('co2_factor', 15, 6)->nullable()->change();
            $table->decimal('ch4_factor', 15, 6)->nullable()->change();
            $table->decimal('n2o_factor', 15, 6)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('emission_factors', function (Blueprint $table) {
            // Eski haline geri döndür
            $table->decimal('factor', 10, 6)->change();
            $table->decimal('co2_factor', 10, 6)->nullable()->change();
            $table->decimal('ch4_factor', 10, 6)->nullable()->change();
            $table->decimal('n2o_factor', 10, 6)->nullable()->change();
        });
    }
};
