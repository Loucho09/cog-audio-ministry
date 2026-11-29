<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            // null = all branches
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('send_email')->default(false);
            $table->boolean('is_public')->default(false);
            $table->dateTime('publish_at')->nullable(); // null = draft
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->timestamps();

            $table->index(['publish_at', 'expires_at']);
            $table->index('notified_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
