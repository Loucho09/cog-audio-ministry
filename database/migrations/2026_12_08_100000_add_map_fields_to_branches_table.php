<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Homepage churches map: where each branch is, its Google Maps link and its logo (all optional). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('facebook_url');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('map_url')->nullable()->after('longitude');
            $table->string('logo_path')->nullable()->after('map_url');
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'map_url', 'logo_path']);
        });
    }
};
