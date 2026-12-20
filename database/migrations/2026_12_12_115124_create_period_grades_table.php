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
        Schema::create('period_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->decimal('total_grade', 6, 2)->nullable();
            $table->decimal('numeric_equivalent', 4, 2)->nullable();
            $table->string('descriptive_equivalent')->nullable();
            $table->string('status_color', 10)->nullable();
            $table->string('status_label')->nullable();
            $table->json('breakdown')->nullable();
            $table->timestamp('computed_at')->nullable();
            $table->boolean('is_posted')->default(false);
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['class_period_id', 'enrollment_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('period_grades');
    }
};
