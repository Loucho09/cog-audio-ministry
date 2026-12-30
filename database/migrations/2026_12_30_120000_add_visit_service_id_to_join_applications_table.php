<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Try-a-Sunday: the service an applicant wants to visit and watch before joining (optional). Additive only. */
    public function up(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->foreignId('visit_service_id')->nullable()->after('available_services')->constrained('services')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visit_service_id');
        });
    }
};
