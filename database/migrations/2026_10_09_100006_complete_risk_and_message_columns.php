<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (! Schema::hasColumn('reports', 'risk_score')) {
                $table->unsignedTinyInteger('risk_score')->nullable();
            }
            if (! Schema::hasColumn('reports', 'risk_level')) {
                $table->string('risk_level', 20)->nullable();
            }
            if (! Schema::hasColumn('reports', 'risk_details')) {
                $table->json('risk_details')->nullable();
            }
        });

        $has = fn (string $column) => Schema::hasColumn('verification_messages', $column);

        Schema::table('verification_messages', function (Blueprint $table) use ($has) {
            if (! $has('verification_id')) {
                $table->foreignId('verification_id')->nullable()->constrained()->cascadeOnDelete();
            }
            if (! $has('emission_source_id')) {
                $table->foreignId('emission_source_id')->nullable()->constrained()->nullOnDelete();
            }
            if (! $has('sender_id')) {
                $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! $has('sender_type')) {
                $table->string('sender_type', 20)->default('verifier');
            }
            if (! $has('message_type')) {
                $table->string('message_type', 40)->default('message');
            }
            if (! $has('message')) {
                $table->text('message')->nullable();
            }
            if (! $has('attachments')) {
                $table->json('attachments')->nullable();
            }
            if (! $has('is_read')) {
                $table->boolean('is_read')->default(false);
            }
            if (! $has('read_at')) {
                $table->timestamp('read_at')->nullable();
            }
            if (! $has('read_by')) {
                $table->foreignId('read_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['risk_score', 'risk_level', 'risk_details']);
        });

        Schema::table('verification_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verification_id');
            $table->dropConstrainedForeignId('emission_source_id');
            $table->dropConstrainedForeignId('sender_id');
            $table->dropConstrainedForeignId('read_by');
            $table->dropColumn(['sender_type', 'message_type', 'message', 'attachments', 'is_read', 'read_at']);
        });
    }
};
