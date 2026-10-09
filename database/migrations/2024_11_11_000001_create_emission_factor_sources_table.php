<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('emission_factor_sources', function (Blueprint $table) {
            $table->id();
            $table->string('source_name', 50)->unique(); // ETKB, IPCC, DEFRA
            $table->text('source_url')->nullable();
            $table->string('check_frequency', 20)->default('monthly'); // weekly, monthly, yearly
            $table->timestamp('last_checked')->nullable();
            $table->date('last_update_found')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(1); // 1 = en yüksek öncelik
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('emission_factor_sources');
    }
};

