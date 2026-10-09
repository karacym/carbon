<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emission_factor_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('emission_factor_imports')->onDelete('cascade');
            $table->foreignId('factor_id')->nullable()->constrained('emission_factors')->onDelete('set null');
            $table->enum('change_type', ['new', 'update', 'no_change']);
            $table->json('old_value')->nullable();
            $table->json('new_value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emission_factor_changes');
    }
};
