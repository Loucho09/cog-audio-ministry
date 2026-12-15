<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Which member invited the applicant (brain/Features/invite-a-friend.md). Nullable; cleared if that member is deleted.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->foreignId('referred_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_user_id');
        });
    }
};
