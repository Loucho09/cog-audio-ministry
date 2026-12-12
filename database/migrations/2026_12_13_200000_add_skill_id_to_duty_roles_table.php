<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The skill a duty role needs (optional). The roster picker shows each person's training level for it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('duty_roles', function (Blueprint $table) {
            $table->foreignId('skill_id')->nullable()->after('name')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('duty_roles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('skill_id');
        });
    }
};
