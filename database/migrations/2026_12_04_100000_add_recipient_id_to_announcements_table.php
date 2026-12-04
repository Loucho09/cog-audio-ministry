<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Private member messages: an announcement for one member (null = branch / all branches, as before).
 * Additive only; existing rows keep recipient_id null.
 * cascadeOnDelete (not nullOnDelete): if the member's account is deleted, their private message goes with it,
 * so it can never turn into a branch-wide post.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('recipient_id')->nullable()->after('branch_id')->constrained('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recipient_id');
        });
    }
};
