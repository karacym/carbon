<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('name');
            $table->string('organization_type', 32)->default('corporate')->after('legal_name')->index();
            $table->string('size_segment', 16)->nullable()->after('organization_type');
            $table->string('tax_number', 32)->nullable()->after('employee_count');
            $table->string('tax_office')->nullable()->after('tax_number');
            $table->string('phone', 32)->nullable()->after('contact_email');
            $table->string('website')->nullable()->after('phone');
            $table->string('district')->nullable()->after('city');
            $table->unsignedSmallInteger('base_year')->nullable();
            $table->decimal('reduction_target_percent', 5, 2)->nullable();
            $table->unsignedSmallInteger('target_year')->nullable();
            $table->string('plan', 32)->default('starter')->index();
            $table->string('status', 16)->default('active')->index();
            $table->date('subscription_ends_at')->nullable();
            $table->text('internal_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'legal_name', 'organization_type', 'size_segment', 'tax_number', 'tax_office',
                'phone', 'website', 'district', 'base_year', 'reduction_target_percent',
                'target_year', 'plan', 'status', 'subscription_ends_at', 'internal_notes',
            ]);
        });
    }
};
