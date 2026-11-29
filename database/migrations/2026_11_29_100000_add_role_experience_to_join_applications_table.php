<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->unsignedSmallInteger('age')->nullable()->change();
            $table->string('role', 32)->nullable()->after('facebook_url');
            $table->string('experience', 32)->nullable()->after('role');
            $table->json('available_services')->nullable()->after('experience');
            $table->text('message')->nullable()->after('available_services');
        });
    }

    public function down(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->dropColumn(['role', 'experience', 'available_services', 'message']);
        });
    }
};
