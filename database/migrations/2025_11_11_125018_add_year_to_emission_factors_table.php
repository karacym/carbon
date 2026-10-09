<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emission_factors', function (Blueprint $table) {
            $table->integer('year')->default(2024)->after('n2o_factor');
        });
        
        // Mevcut kayıtları 2024 yılı ile güncelle
        DB::table('emission_factors')->update(['year' => 2024]);
    }

    public function down(): void
    {
        Schema::table('emission_factors', function (Blueprint $table) {
            $table->dropColumn('year');
        });
    }
};
