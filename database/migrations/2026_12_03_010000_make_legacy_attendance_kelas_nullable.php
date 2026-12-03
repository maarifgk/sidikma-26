<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sidikma_induk';

    public function up(): void
    {
        if (! Schema::hasTable('attendance_settings') || ! Schema::hasColumn('attendance_settings', 'kelas_id')) {
            return;
        }

        Schema::table('attendance_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('kelas_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Do not make this column required again: existing school-level rows
        // intentionally do not have a legacy class reference.
    }
};
