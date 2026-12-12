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
        Schema::table('class_offerings', function (Blueprint $table) {
            $table->foreignId('grading_scheme_id')->nullable()->after('room')
                ->constrained()->restrictOnDelete();
            $table->foreignId('weight_profile_id')->nullable()->after('grading_scheme_id')
                ->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('class_offerings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grading_scheme_id');
            $table->dropConstrainedForeignId('weight_profile_id');
        });
    }
};
