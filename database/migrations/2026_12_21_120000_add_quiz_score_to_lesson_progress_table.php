<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Training v2 slice 1: the lesson quiz is scored on the server. Additive and nullable: existing rows keep working.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->unsignedTinyInteger('quiz_score')->nullable()->after('best_score');
            $table->timestamp('quiz_passed_at')->nullable()->after('quiz_score');
        });
    }

    public function down(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->dropColumn(['quiz_score', 'quiz_passed_at']);
        });
    }
};
