<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->json('roles')->nullable()->after('role');
            $table->boolean('special_events')->default(false)->after('available_services');
        });

        // Backfill: the old single role becomes a one-item list.
        DB::table('join_applications')->whereNotNull('role')->orderBy('id')->each(function ($row) {
            DB::table('join_applications')->where('id', $row->id)->update(['roles' => json_encode([$row->role])]);
        });
    }

    public function down(): void
    {
        // The single `role` column still holds the first pick, so nothing is lost.
        Schema::table('join_applications', function (Blueprint $table) {
            $table->dropColumn(['roles', 'special_events']);
        });
    }
};
