<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phones with the COG Audio app that ring before a duty (App\Services\DutyAlarm). A row starts as a waiting connection (code_hash) and
 * becomes a connected phone (key_hash). Codes, keys and browser ids are stored as SHA-256 only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alarm_phones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('browser_hash', 64)->index();
            $table->string('challenge', 43)->nullable();
            $table->char('code_hash', 64)->nullable()->unique();
            $table->dateTime('code_expires_at')->nullable()->index();
            $table->char('key_hash', 64)->nullable()->unique();
            $table->dateTime('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alarm_phones');
    }
};
