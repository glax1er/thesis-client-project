<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Grade scale rows split into two kinds (decision 12):
     * - 'transmutation': min_score is an INITIAL grade lower bound,
     *   numeric_equivalent is the transmuted term grade.
     * - 'descriptor': min_score is a TRANSMUTED grade lower bound,
     *   descriptive_equivalent is the label.
     * Existing rows are descriptors by default. Uniqueness now spans
     * (scheme, type, min_score) so both tables can share a bound.
     */
    public function up(): void
    {
        Schema::table('grade_scale_rows', function (Blueprint $table) {
            $table->string('type', 20)->default('descriptor')->after('grading_scheme_id');
        });

        // Add the replacement unique BEFORE dropping the old one: the
        // old index backs the grading_scheme_id foreign key, and
        // MySQL refuses to drop it while it is the only index
        // starting with that column (error 1553).
        Schema::table('grade_scale_rows', function (Blueprint $table) {
            $table->unique(['grading_scheme_id', 'type', 'min_score']);
        });

        Schema::table('grade_scale_rows', function (Blueprint $table) {
            $table->dropUnique(['grading_scheme_id', 'min_score']);
        });
    }

    public function down(): void
    {
        Schema::table('grade_scale_rows', function (Blueprint $table) {
            $table->unique(['grading_scheme_id', 'min_score']);
        });

        Schema::table('grade_scale_rows', function (Blueprint $table) {
            $table->dropUnique(['grading_scheme_id', 'type', 'min_score']);
            $table->dropColumn('type');
        });
    }
};
