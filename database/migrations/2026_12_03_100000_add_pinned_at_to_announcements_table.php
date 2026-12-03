<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->timestamp('pinned_at')->nullable()->after('is_pinned');
            $table->index(['branch_id', 'is_pinned']);
        });

        DB::table('announcements')->where('is_pinned', true)->update(['pinned_at' => DB::raw('updated_at')]);

        // Keep only the newest pin per scope (each branch, and the all-branches null scope).
        $scopes = DB::table('announcements')->where('is_pinned', true)->distinct()->pluck('branch_id');

        foreach ($scopes as $branchId) {
            $keep = DB::table('announcements')
                ->where('is_pinned', true)
                ->when($branchId === null, fn ($q) => $q->whereNull('branch_id'), fn ($q) => $q->where('branch_id', $branchId))
                ->orderByDesc('pinned_at')
                ->orderByDesc('id')
                ->value('id');

            DB::table('announcements')
                ->where('is_pinned', true)
                ->where('id', '!=', $keep)
                ->when($branchId === null, fn ($q) => $q->whereNull('branch_id'), fn ($q) => $q->where('branch_id', $branchId))
                ->update(['is_pinned' => false, 'pinned_at' => null]);
        }
    }

    public function down(): void
    {
        // MySQL reuses the composite index for the branch_id foreign key,
        // so give the FK its own index before dropping the composite one.
        if (! Schema::hasIndex('announcements', ['branch_id'])) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->index('branch_id');
            });
        }

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['branch_id', 'is_pinned']);
            $table->dropColumn('pinned_at');
        });
    }
};
