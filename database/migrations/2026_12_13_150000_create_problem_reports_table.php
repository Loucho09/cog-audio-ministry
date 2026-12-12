<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('page_url', 255)->nullable();
            $table->text('message');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_reports');
    }
};
