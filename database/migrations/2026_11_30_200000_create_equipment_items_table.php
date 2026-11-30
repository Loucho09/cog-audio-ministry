<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('category', 60);
            $table->string('serial_no', 100)->nullable();
            $table->string('location', 120)->nullable();
            $table->string('qr_token', 32)->unique();
            $table->string('status', 20)->default('available')->index();
            $table->text('notes')->nullable();
            $table->dateTime('last_checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_items');
    }
};
