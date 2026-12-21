<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Practice songs that admins upload for the mixer simulator (App\Services\PracticeSongs, brain/Features/practice-songs.md).
 * Additive only: two new tables. No existing data changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_songs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('artist', 120)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('practice_song_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_song_id')->constrained()->cascadeOnDelete();
            $table->string('channel'); // a key of config('training.simulator_channels')
            $table->string('path');
            $table->string('original_name');
            $table->unsignedInteger('size');
            $table->string('mime');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['practice_song_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_song_tracks');
        Schema::dropIfExists('practice_songs');
    }
};
