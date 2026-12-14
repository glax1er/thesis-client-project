<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * With DO 015 transmutation (decision 12), total_grade holds the
     * TRANSMUTED term grade (whole number as decimal) and this column
     * holds the weighted initial percentage it came from. Null on
     * rows computed before this column existed.
     */
    public function up(): void
    {
        Schema::table('period_grades', function (Blueprint $table) {
            $table->decimal('initial_grade', 6, 2)->nullable()->after('total_grade');
        });
    }

    public function down(): void
    {
        Schema::table('period_grades', function (Blueprint $table) {
            $table->dropColumn('initial_grade');
        });
    }
};
