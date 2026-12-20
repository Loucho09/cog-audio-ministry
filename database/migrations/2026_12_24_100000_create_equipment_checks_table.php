<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('result', 20);
            $table->string('note', 500)->nullable();
            $table->dateTime('checked_at');
            $table->timestamps();

            $table->index(['equipment_item_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_checks');
    }
};
