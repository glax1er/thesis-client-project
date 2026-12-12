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
        Schema::create('student_interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_grade_id')->constrained()->restrictOnDelete();
            $table->foreignId('intervention_type_id')->constrained()->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['period_grade_id', 'intervention_type_id'], 'student_interv_grade_type_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_interventions');
    }
};
