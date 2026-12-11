<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Members who serve the same duty at the same weekly service (brain/Features/regular-volunteers.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regular_duties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('duty_role_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'service_id', 'duty_role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regular_duties');
    }
};
