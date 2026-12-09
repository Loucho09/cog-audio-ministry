<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Simple roster: every event has a kind (regular, special, ministry); ministry events name the host ministry. Existing rows become regular. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('kind', 20)->default('regular')->after('name');
            $table->string('host_ministry', 60)->nullable()->after('kind');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['kind', 'host_ministry']);
        });
    }
};
