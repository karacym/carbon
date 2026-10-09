<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'supporting_documents',
        'primary_document_type',
        'document_notes',
        'document_request_count',
        'documents_verified',
        'documents_verified_at',
        'documents_verified_by',
    ];

    public function up(): void
    {
        $missing = fn (string $column) => ! Schema::hasColumn('report_emission_sources', $column);

        Schema::table('report_emission_sources', function (Blueprint $table) use ($missing) {
            if ($missing('supporting_documents')) {
                $table->json('supporting_documents')->nullable();
            }
            if ($missing('primary_document_type')) {
                $table->string('primary_document_type', 50)->nullable();
            }
            if ($missing('document_notes')) {
                $table->text('document_notes')->nullable();
            }
            if ($missing('document_request_count')) {
                $table->unsignedInteger('document_request_count')->default(0);
            }
            if ($missing('documents_verified')) {
                $table->boolean('documents_verified')->default(false);
            }
            if ($missing('documents_verified_at')) {
                $table->timestamp('documents_verified_at')->nullable();
            }
            if ($missing('documents_verified_by')) {
                $table->foreignId('documents_verified_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('report_emission_sources', function (Blueprint $table) {
            if (Schema::hasColumn('report_emission_sources', 'documents_verified_by')) {
                $table->dropConstrainedForeignId('documents_verified_by');
            }
        });

        $existing = array_values(array_filter(
            array_diff(self::COLUMNS, ['documents_verified_by']),
            fn (string $column) => Schema::hasColumn('report_emission_sources', $column)
        ));

        if ($existing) {
            Schema::table('report_emission_sources', fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
