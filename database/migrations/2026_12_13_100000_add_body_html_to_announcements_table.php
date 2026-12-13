<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rich announcements: the formatted message (cleaned HTML, App\Support\AnnouncementHtml) next to the plain `body`,
 * which stays for emails, phone pushes, excerpts and the homepage. Additive only; existing rows keep body_html null
 * and show their plain body as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->mediumText('body_html')->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('body_html');
        });
    }
};
