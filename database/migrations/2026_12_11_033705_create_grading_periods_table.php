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
        Schema::create('grading_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_scheme_id')->constrained()->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('grading_periods')->restrictOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('sequence');
            $table->decimal('final_weight', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grading_periods');
    }
};
