<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin learning center (App\Support\AdminTutorials): each admin's own progress per page tutorial, and when they saw the welcome.
 * Additive only: one new table and one nullable column. No existing data changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_tutorial_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tutorial', 40);
            $table->unsignedSmallInteger('step')->default(0);
            $table->unsignedSmallInteger('furthest')->default(0);
            $table->unsignedSmallInteger('total')->default(0);
            $table->unsignedSmallInteger('times_completed')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'tutorial']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('admin_welcome_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('admin_welcome_at'));
        Schema::dropIfExists('admin_tutorial_progress');
    }
};
