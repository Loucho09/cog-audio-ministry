<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Problem reports become tickets: a status, the resolution and a history of replies and changes. Additive only; old reports keep their data. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('problem_reports', function (Blueprint $table) {
            $table->string('status', 20)->default('open')->after('message');
            $table->text('resolution')->nullable()->after('status');
            $table->timestamp('status_changed_at')->nullable()->after('resolved_at');
            $table->index('status');
        });

        // Reports already marked fixed are resolved tickets.
        DB::table('problem_reports')->whereNotNull('resolved_at')->update(['status' => 'resolved']);

        Schema::create('problem_report_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->text('body')->nullable();
            $table->timestamps();
            $table->index(['problem_report_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_report_events');

        Schema::table('problem_reports', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'resolution', 'status_changed_at']);
        });
    }
};
