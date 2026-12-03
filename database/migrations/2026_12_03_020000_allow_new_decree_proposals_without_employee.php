<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sidikma_induk';

    public function up(): void
    {
        if (! Schema::hasTable('decree_proposals') || ! Schema::hasColumn('decree_proposals', 'employee_id')) {
            return;
        }

        Schema::table('decree_proposals', function (Blueprint $table): void {
            $table->unsignedBigInteger('employee_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep employee_id nullable because new proposals are intentionally
        // snapshot-only until an admin approves and creates the employee.
    }
};
