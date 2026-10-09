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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('report_code', 191)->unique();
            $table->year('year');
            $table->decimal('total_scope1', 15, 2)->default(0);
            $table->decimal('total_scope2', 15, 2)->default(0);
            $table->decimal('total_scope3', 15, 2)->default(0);
            $table->decimal('total_emission', 15, 2)->default(0);
            $table->string('pdf_path', 191)->nullable();
            $table->string('hash_value', 191)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'year']);
            $table->index('report_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};

