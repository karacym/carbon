<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('reports', function (Blueprint $table) {
            // Versiyon bilgileri
            $table->string('version_number', 20)->default('v1.0')->after('hash_value');
            $table->boolean('is_current_version')->default(true)->after('version_number');
            
            // Veri dönemi
            $table->date('data_period_start')->nullable()->after('year');
            $table->date('data_period_end')->nullable()->after('data_period_start');
            
            // Snapshot zamanı
            $table->timestamp('snapshot_at')->nullable()->after('created_at')->comment('Verilerin dondurul duğu an');
        });
    }

    public function down()
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['version_number', 'is_current_version', 'data_period_start', 'data_period_end', 'snapshot_at']);
        });
    }
};

