<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('status_rules', function (Blueprint $table) {
            $table->unique(['grading_scheme_id', 'min_score'], 'status_rules_scheme_min_unique');
        });

        Schema::table('class_status_rules', function (Blueprint $table) {
            $table->unique(['class_offering_id', 'min_score'], 'class_status_rules_offering_min_unique');
        });

        // Audit FKs: deleting a referenced user must be restricted (deactivate instead).
        // Only the delete action changes; the columns stay nullable.
        Schema::table('period_grades', function (Blueprint $table) {
            $table->dropForeign(['posted_by']);
        });
        Schema::table('period_grades', function (Blueprint $table) {
            $table->foreign('posted_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('class_periods', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
        });
        Schema::table('class_periods', function (Blueprint $table) {
            $table->foreign('approved_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('student_interventions', function (Blueprint $table) {
            $table->dropForeign(['recorded_by']);
        });
        Schema::table('student_interventions', function (Blueprint $table) {
            $table->foreign('recorded_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('contact_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guardians', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('student_interventions', function (Blueprint $table) {
            $table->dropForeign(['recorded_by']);
        });
        Schema::table('student_interventions', function (Blueprint $table) {
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('class_periods', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
        });
        Schema::table('class_periods', function (Blueprint $table) {
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('period_grades', function (Blueprint $table) {
            $table->dropForeign(['posted_by']);
        });
        Schema::table('period_grades', function (Blueprint $table) {
            $table->foreign('posted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('class_status_rules', function (Blueprint $table) {
            $table->dropUnique('class_status_rules_offering_min_unique');
        });

        Schema::table('status_rules', function (Blueprint $table) {
            $table->dropUnique('status_rules_scheme_min_unique');
        });
    }
};
