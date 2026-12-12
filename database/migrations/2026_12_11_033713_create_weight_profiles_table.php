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
        Schema::create('weight_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_scheme_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unique(['grading_scheme_id', 'name']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weight_profiles');
    }
};
