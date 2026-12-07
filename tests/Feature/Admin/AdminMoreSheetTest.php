<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Str;

/** The More sheet lists Filament's own navigation (same as the PC sidebar), so each role sees only the pages it may open. */
function msSheet(string $html, string $id): string
{
    return Str::between($html, 'id="'.$id.'" x-show', '</ul>');
}

it('renders the More sheet from the Filament navigation for a branch-admin, on /admin and /dashboard', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->create();

    foreach (['/admin', '/dashboard'] as $url) {
        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

        foreach (['admin-more'] as $id) {
            expect(msSheet($html, $id))
                ->toContain('href="'.AnnouncementResource::getUrl('index').'"')
                ->toContain('href="'.JoinApplicationResource::getUrl('index').'"')
                ->not->toContain('href="'.BranchResource::getUrl('index').'"');
        }

        // Settings and Log out moved to the user menu (one admin nav, 2026-12-07).
        expect(Str::between($html, 'id="admin-user-menu"', '</ul>'))->toContain('href="'.route('settings.edit').'"')->toContain('Log out');
    }
});

it('renders the More sheet for the super-admin, including super-admin pages', function () {
    $super = User::factory()->superAdmin()->create();

    foreach (['/admin', '/dashboard'] as $url) {
        $html = $this->actingAs($super)->get($url)->assertOk()->getContent();

        expect(msSheet($html, 'admin-more'))
            ->toContain('href="'.AnnouncementResource::getUrl('index').'"')
            ->toContain('href="'.BranchResource::getUrl('index').'"');
    }
});
