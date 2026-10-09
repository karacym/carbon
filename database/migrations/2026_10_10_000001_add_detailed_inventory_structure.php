<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('facilities')) {
            Schema::create('facilities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('legal_entity')->nullable();
                $table->string('address')->nullable();
                $table->string('city', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('inventory_years')) {
            Schema::create('inventory_years', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->unsignedSmallInteger('year');
                $table->decimal('materiality_threshold', 5, 2)->default(5);
                $table->json('category_notes')->nullable();
                $table->json('energy')->nullable();
                $table->json('intensity_metrics')->nullable();
                $table->text('change_explanation')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'year']);
            });
        }

        Schema::table('emission_sources', function (Blueprint $table) {
            $table->decimal('emission_factor', 15, 6)->change();
            if (! Schema::hasColumn('emission_sources', 'facility_id')) {
                $table->foreignId('facility_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
                $table->string('subcategory')->nullable()->after('category');
                $table->string('iso_category', 8)->nullable()->after('scope');
                $table->unsignedTinyInteger('scope3_category')->nullable()->after('iso_category');
                $table->string('data_source', 20)->nullable()->after('unit');
                $table->decimal('activity_uncertainty', 6, 2)->nullable()->after('data_source');
                $table->decimal('factor_uncertainty', 6, 2)->nullable()->after('activity_uncertainty');
                $table->string('gas_type', 20)->nullable()->after('factor_uncertainty');
                $table->json('calculation_inputs')->nullable()->after('gas_type');
                $table->string('custom_factor_source')->nullable()->after('emission_factor_id');
            }
        });

        Schema::table('report_emission_sources', function (Blueprint $table) {
            $table->decimal('emission_factor', 15, 6)->change();
            if (! Schema::hasColumn('report_emission_sources', 'iso_category')) {
                $table->string('facility_name')->nullable()->after('category');
                $table->string('iso_category', 8)->nullable()->after('scope');
                $table->unsignedTinyInteger('scope3_category')->nullable()->after('iso_category');
                $table->string('data_source', 20)->nullable()->after('unit');
                $table->decimal('activity_uncertainty', 6, 2)->nullable()->after('data_source');
                $table->decimal('factor_uncertainty', 6, 2)->nullable()->after('activity_uncertainty');
                $table->string('gas_type', 20)->nullable()->after('factor_uncertainty');
                $table->json('gas_split')->nullable()->after('gas_type');
            }
        });

        Schema::table('emission_factors', function (Blueprint $table) {
            if (! Schema::hasColumn('emission_factors', 'iso_category')) {
                $table->string('iso_category', 8)->nullable()->after('unit');
                $table->unsignedTinyInteger('scope3_category')->nullable()->after('iso_category');
                $table->decimal('uncertainty', 6, 2)->nullable()->after('tier');
                $table->string('gas_type', 20)->nullable()->after('fuel_type');
            }
        });

        Schema::table('reports', function (Blueprint $table) {
            if (! Schema::hasColumn('reports', 'inventory_snapshot')) {
                $table->json('inventory_snapshot')->nullable()->after('snapshot_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reports', fn (Blueprint $t) => $t->dropColumn('inventory_snapshot'));
        Schema::table('emission_factors', fn (Blueprint $t) => $t->dropColumn(['iso_category', 'scope3_category', 'uncertainty', 'gas_type']));
        Schema::table('report_emission_sources', fn (Blueprint $t) => $t->dropColumn(['facility_name', 'iso_category', 'scope3_category', 'data_source', 'activity_uncertainty', 'factor_uncertainty', 'gas_type', 'gas_split']));
        Schema::table('emission_sources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('facility_id');
            $table->dropColumn(['subcategory', 'iso_category', 'scope3_category', 'data_source', 'activity_uncertainty', 'factor_uncertainty', 'gas_type', 'calculation_inputs', 'custom_factor_source']);
        });
        Schema::dropIfExists('inventory_years');
        Schema::dropIfExists('facilities');
    }
};
