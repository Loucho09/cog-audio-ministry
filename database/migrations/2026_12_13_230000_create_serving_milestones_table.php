<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serving_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('milestone');
            $table->timestamp('reached_at');
            $table->timestamps();
            $table->unique(['user_id', 'milestone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serving_milestones');
    }
};
