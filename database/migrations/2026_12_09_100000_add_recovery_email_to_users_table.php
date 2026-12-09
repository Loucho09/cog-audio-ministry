<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Recovery email (brain/Features/recovery-email.md): additive only, existing rows get nulls. */
return new class extends Migration
{
    private const USER_COLUMNS = [
        'recovery_email',
        'recovery_email_verified_at',
        'pending_recovery_email',
        'recovery_email_skipped_at',
    ];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'recovery_email')) {
                $table->string('recovery_email')->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'recovery_email_verified_at')) {
                $table->timestamp('recovery_email_verified_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'pending_recovery_email')) {
                $table->string('pending_recovery_email')->nullable();
            }
            if (! Schema::hasColumn('users', 'recovery_email_skipped_at')) {
                $table->timestamp('recovery_email_skipped_at')->nullable();
            }
        });

        if (! Schema::hasTable('security_events')) {
            Schema::create('security_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('action');
                $table->json('meta')->nullable();
                $table->string('ip')->nullable();
                $table->timestamps();
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'recovery_email')) {
                $table->dropUnique(['recovery_email']);
            }
            $table->dropColumn(array_values(array_filter(
                self::USER_COLUMNS,
                fn (string $column) => Schema::hasColumn('users', $column),
            )));
        });
    }
};
