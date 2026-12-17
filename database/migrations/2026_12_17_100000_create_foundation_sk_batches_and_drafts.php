<?php

// Tanpa foreign key (mengikuti repair_foundation_sk_tables): tipe kolom id di server bisa berbeda.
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
                $table->unsignedBigInteger('sk_template_id')->index();
                $table->string('scope', 20); // user | school | period
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('decree_period', 20)->nullable();
                $table->unsignedInteger('nomor_awal')->default(1);
                $table->unsignedTinyInteger('digit_nomor')->default(4);
                $table->string('nomor_text', 150)->nullable();
                $table->date('tanggal_sk');
                $table->string('signer_name')->nullable();
                $table->string('signer_title')->nullable();
                $table->string('status', 20)->default('draft');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('foundation_sk_drafts')) {
            Schema::create('foundation_sk_drafts', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('batch_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedInteger('nomor_urut');
                $table->string('nomor_sk', 190)->nullable();
                $table->date('tanggal_sk');
                $table->string('signer_name')->nullable();
                $table->string('signer_title')->nullable();
                $table->string('status', 20)->default('draft');
                $table->unsignedBigInteger('document_id')->nullable();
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
