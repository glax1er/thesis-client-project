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
        Schema::create('assessment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_component_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->date('given_on')->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->unsignedTinyInteger('sequence');
            $table->unique(
                ['class_period_id', 'grade_component_id', 'sequence'],
                'assessment_items_slot_unique'
            );
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_items');
    }
};
