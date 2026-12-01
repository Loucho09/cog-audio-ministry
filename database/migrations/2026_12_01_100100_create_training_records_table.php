<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->restrictOnDelete();
            $table->string('level', 20);
            $table->date('trained_on');
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trainer_name', 120)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'skill_id', 'trained_on']);
            $table->index(['branch_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_records');
    }
};
