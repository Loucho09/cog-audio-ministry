<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Where you're signed in" on Profile (App\Services\SignedInDevices). Additive: a new table and one nullable column. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            $table->string('browser', 40)->nullable();
            $table->string('platform', 40)->nullable();
            $table->string('kind', 10)->nullable();
            $table->string('agent_hash', 40)->nullable();
            $table->string('country', 2)->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'key']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('devices_signed_out_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('devices_signed_out_at');
        });

        Schema::dropIfExists('user_devices');
    }
};
