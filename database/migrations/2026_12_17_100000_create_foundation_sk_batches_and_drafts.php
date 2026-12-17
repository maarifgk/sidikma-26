<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('foundation_sk_batches')) {
            Schema::create('foundation_sk_batches', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->foreignId('sk_template_id')->constrained('foundation_sk_templates')->cascadeOnDelete();
                $table->string('scope', 20); // user | school | period
                $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('decree_period', 20)->nullable();
                $table->unsignedInteger('nomor_awal')->default(1);
                $table->unsignedTinyInteger('digit_nomor')->default(4);
                $table->string('nomor_text', 150)->nullable();
                $table->date('tanggal_sk');
                $table->string('signer_name')->nullable();
                $table->string('signer_title')->nullable();
                $table->string('status', 20)->default('draft');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('foundation_sk_drafts')) {
            Schema::create('foundation_sk_drafts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('batch_id')->constrained('foundation_sk_batches')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('nomor_urut');
                $table->string('nomor_sk', 190)->nullable();
                $table->date('tanggal_sk');
                $table->string('signer_name')->nullable();
                $table->string('signer_title')->nullable();
                $table->string('status', 20)->default('draft');
                $table->foreignId('document_id')->nullable()->constrained('foundation_sk_documents')->nullOnDelete();
                $table->timestamps();
                $table->unique(['batch_id', 'user_id']);
            });
        }

        if (Schema::hasTable('foundation_sk_documents') && ! Schema::hasColumn('foundation_sk_documents', 'nomor_sk')) {
            Schema::table('foundation_sk_documents', function (Blueprint $table): void {
                $table->string('nomor_sk', 190)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('foundation_sk_documents') && Schema::hasColumn('foundation_sk_documents', 'nomor_sk')) {
            Schema::table('foundation_sk_documents', function (Blueprint $table): void {
                $table->dropUnique(['nomor_sk']);
                $table->dropColumn('nomor_sk');
            });
        }
        Schema::dropIfExists('foundation_sk_drafts');
        Schema::dropIfExists('foundation_sk_batches');
    }
};
