<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Additive and nullable: "Ask one person" stores who was asked. Existing swaps keep NULL (asked everyone).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('duty_swaps', function (Blueprint $table) {
            $table->foreignId('requested_user_id')->nullable()->after('claimed_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('duty_swaps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requested_user_id');
        });
    }
};
