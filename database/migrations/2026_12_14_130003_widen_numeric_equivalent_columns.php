<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transmuted term grades reach 100 (decision 12), which does not
     * fit the original decimal(4,2) numeric_equivalent columns
     * (max 99.99). Widen both to decimal(6,2); values only, existing
     * rows untouched.
     */
    public function up(): void
    {
        Schema::table('grade_scale_rows', function (Blueprint $table) {
            $table->decimal('numeric_equivalent', 6, 2)->nullable()->change();
        });

        Schema::table('period_grades', function (Blueprint $table) {
            $table->decimal('numeric_equivalent', 6, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('grade_scale_rows', function (Blueprint $table) {
            $table->decimal('numeric_equivalent', 4, 2)->nullable()->change();
        });

        Schema::table('period_grades', function (Blueprint $table) {
            $table->decimal('numeric_equivalent', 4, 2)->nullable()->change();
        });
    }
};
