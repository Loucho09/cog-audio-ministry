<?php

namespace App\Filament\Pages;

use App\Services\AdminHome;
use Filament\Pages\Dashboard;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

/**
 * The /admin home: the same overview as /dashboard (App\Services\AdminHome + the admin-home partials), built to the owner's
 * design lock (docs/design/admin-dashboard/reference, 2026-12-04): its own sidebar / rail / bottom menu, nothing else on the page
 * (the old dashboard widgets are left off; Filament's sidebar and top bar are hidden here by resources/css/filament/admin-home.css).
 * Branch scoping lives in AdminOverview: a branch-admin asking for another branch gets 403, an unknown branch 404.
 */
class Overview extends Dashboard
{
    /**
     * Super-admin branch switcher (?branch=ID); null = all branches. A string so a bad value (?branch=abc) never breaks
     * the page: anything that is not a whole number is ignored, like /dashboard does. Re-checked by AdminHome on every render.
     */
    #[Url]
    public ?string $branch = null;

    /** First item of the admin menu (order set in AdminPanelProvider). */
    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('terms.admin_home.overview');
    }

    public function getTitle(): string|Htmlable
    {
        return __('terms.admin_home.overview');
    }

    /** The overview prints its own h1 ("N things need you today"), so Filament's page heading is left out. */
    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.pages.overview')
                ->viewData(fn (AdminHome $home): array => $home->for(
                    auth()->user(),
                    $this->branchId(),
                    fn (?int $branchId) => static::getUrl(array_filter(['branch' => $branchId])),
                )),
        ]);
    }

    private function branchId(): ?int
    {
        return is_string($this->branch) && ctype_digit($this->branch) && (int) $this->branch > 0 ? (int) $this->branch : null;
    }
}
