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
        Schema::create('status_rule_actions', function (Blueprint $table) {
            $table->foreignId('status_rule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('intervention_type_id')->constrained()->restrictOnDelete();
            $table->primary(['status_rule_id', 'intervention_type_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_rule_actions');
    }
};
