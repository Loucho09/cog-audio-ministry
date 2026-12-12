<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "How did you hear about us?" (brain/Features/how-did-you-hear.md). Nullable: optional, and old applications have none.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->string('heard_from', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->dropColumn('heard_from');
        });
    }
};
