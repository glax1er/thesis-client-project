<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * DO 015 s. 2026 (decision 12): SY 2026-27 converts the initial
     * grade through the adjusted transmutation table; from SY 2027-28
     * there is no transmutation (zero-based). Per-scheme switch.
     */
    public function up(): void
    {
        Schema::table('grading_schemes', function (Blueprint $table) {
            $table->boolean('uses_transmutation')->default(true)->after('is_default');
        });
    }

    public function down(): void
    {
        Schema::table('grading_schemes', function (Blueprint $table) {
            $table->dropColumn('uses_transmutation');
        });
    }
};
