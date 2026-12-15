<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** New volunteer path (brain/Features: welcome talk, shadow a service, first duty). Additive and nullable only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('path_started_at')->nullable();
            $table->timestamp('welcomed_at')->nullable();
            $table->timestamp('shadowed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['path_started_at', 'welcomed_at', 'shadowed_at']);
        });
    }
};
