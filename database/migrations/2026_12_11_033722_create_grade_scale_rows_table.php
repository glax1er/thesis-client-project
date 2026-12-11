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
        Schema::create('grade_scale_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_scheme_id')->constrained()->cascadeOnDelete();
            $table->decimal('min_score', 6, 2);
            $table->decimal('numeric_equivalent', 4, 2)->nullable();
            $table->string('descriptive_equivalent')->nullable();
            $table->boolean('is_passing')->default(false);
            $table->unique(['grading_scheme_id', 'min_score']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_scale_rows');
    }
};
