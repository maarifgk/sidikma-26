<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('foundation_sk_number_settings')) {
            return;
        }

        Schema::table('foundation_sk_number_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('foundation_sk_number_settings', 'nomor_akhir')) {
                $table->unsignedInteger('nomor_akhir')->nullable()->after('nomor_awal');
            }
            if (! Schema::hasColumn('foundation_sk_number_settings', 'school_ids')) {
                $table->json('school_ids')->nullable()->after('nomor_text');
            }
            if (! Schema::hasColumn('foundation_sk_number_settings', 'user_ids')) {
                $table->json('user_ids')->nullable()->after('school_ids');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('foundation_sk_number_settings')) {
            return;
        }

        Schema::table('foundation_sk_number_settings', function (Blueprint $table): void {
            foreach (['nomor_akhir', 'school_ids', 'user_ids'] as $column) {
                if (Schema::hasColumn('foundation_sk_number_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
