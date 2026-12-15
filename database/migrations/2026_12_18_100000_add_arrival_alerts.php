<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Church arrival alerts (brain/Features/arrival-alerts.md): a welcome message on a member's phone when they arrive at a church.
 * Additive only: new columns with safe defaults (everything off), and a new table that keeps only arrival times, never a location.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->boolean('arrival_alerts_on')->default(false);
            $table->unsignedSmallInteger('arrival_radius')->default(100);
            $table->string('arrival_title', 80)->nullable();
            $table->string('arrival_message', 240)->nullable();
            $table->string('arrival_link', 255)->nullable();
            $table->unsignedSmallInteger('arrival_cooldown_hours')->default(12);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('arrival_alerts')->default(false);
        });

        Schema::create('church_arrivals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->timestamp('arrived_at');
            $table->timestamps();
            $table->index(['user_id', 'branch_id', 'arrived_at']);
            $table->index('arrived_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('church_arrivals');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('arrival_alerts'));
        Schema::table('branches', fn (Blueprint $table) => $table->dropColumn([
            'arrival_alerts_on', 'arrival_radius', 'arrival_title', 'arrival_message', 'arrival_link', 'arrival_cooldown_hours',
        ]));
    }
};
