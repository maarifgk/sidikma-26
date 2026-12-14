<?php

// REC-11 / RCA-009 / REC11-DEF-005:
// EditEmployee persists the model's rank and grade fields. The employee
// fixture must include the audited application migration that defines them.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->string('rank', 100)->nullable()->after('nip');
            $table->string('grade', 50)->nullable()->after('rank');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropColumn(['rank', 'grade']);
        });
    }
};
