<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['foundation_sk_batches', 'foundation_sk_drafts'] as $tableName) {
            if (! Schema::hasTable($tableName)) continue;

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'berlaku_mulai')) $table->date('berlaku_mulai')->nullable();
                if (! Schema::hasColumn($tableName, 'berlaku_sampai')) $table->date('berlaku_sampai')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['foundation_sk_batches', 'foundation_sk_drafts'] as $tableName) {
            if (! Schema::hasTable($tableName)) continue;

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                foreach (['berlaku_mulai', 'berlaku_sampai'] as $column) {
                    if (Schema::hasColumn($tableName, $column)) $table->dropColumn($column);
                }
            });
        }
    }
};
