<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dönem sistemi daha önce install-period-system.php ile elle kuruluyordu.
 * Kolonlar zaten varsa bu migration hiçbir şeyi değiştirmez.
 */
return new class extends Migration
{
    public function up(): void
    {
        $addedSourcePeriod = false;

        Schema::table('emission_sources', function (Blueprint $table) use (&$addedSourcePeriod) {
            if (! Schema::hasColumn('emission_sources', 'period_type')) {
                $table->string('period_type', 16)->default('annual')->after('year');
                $addedSourcePeriod = true;
            }
            if (! Schema::hasColumn('emission_sources', 'period_value')) {
                $table->string('period_value', 10)->nullable()->after('period_type');
            }
            if (! Schema::hasColumn('emission_sources', 'status')) {
                $table->string('status', 16)->default('draft')->after('is_locked');
            }
        });

        Schema::table('reports', function (Blueprint $table) {
            if (! Schema::hasColumn('reports', 'report_type')) {
                $table->string('report_type', 16)->default('annual')->after('year');
            }
            if (! Schema::hasColumn('reports', 'report_period')) {
                $table->string('report_period', 10)->nullable()->after('report_type');
            }
        });

        if ($addedSourcePeriod) {
            DB::table('emission_sources')->whereNotNull('month')->update([
                'period_type' => 'monthly',
                'period_value' => DB::raw('month'),
            ]);
            DB::table('emission_sources')->where('is_locked', true)->update(['status' => 'locked']);
        }
    }

    public function down(): void
    {
        //
    }
};
