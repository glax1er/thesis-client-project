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
        Schema::create('weight_profile_items', function (Blueprint $table) {
            $table->foreignId('weight_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grade_component_id')->constrained()->restrictOnDelete();
            $table->decimal('weight', 5, 2);
            $table->primary(['weight_profile_id', 'grade_component_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weight_profile_items');
    }
};
