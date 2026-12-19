<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SHS sections belong to a strand (e.g. STEM, ABM, TVL-ICT).
     * Free text on purpose: the set of strands a school offers is not
     * fixed by the schema (decision 11: SHS only).
     */
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->string('strand')->nullable()->after('year_level');
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropColumn('strand');
        });
    }
};
