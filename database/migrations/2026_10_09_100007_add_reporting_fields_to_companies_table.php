<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'nace_code')) {
                $table->string('nace_code', 16)->nullable()->after('sector');
            }
            if (! Schema::hasColumn('companies', 'annual_revenue')) {
                $table->decimal('annual_revenue', 18, 2)->nullable()->after('employee_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['nace_code', 'annual_revenue']);
        });
    }
};
