<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * App version control (brain/Features/android-app.md): one row per app (android, ios), set by the super admin on Admin > App versions.
 * Additive only: a new table. Without a row, the app versions in the environment (ANDROID_VERSION, IOS_VERSION, ...) still count.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_versions', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 10)->unique();
            $table->unsignedInteger('latest_version')->default(0);
            $table->string('latest_version_name', 20)->nullable();
            $table->unsignedInteger('minimum_version')->default(0);
            $table->string('download_url', 500)->nullable();
            $table->string('message', 240)->nullable();
            $table->boolean('force_update')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_versions');
    }
};
