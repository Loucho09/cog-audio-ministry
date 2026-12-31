<?php

namespace App\Http\Controllers;

use App\Actions\UpcomingServices;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\GalleryImage;
use App\Models\MemberStory;
use App\Support\GalleryThumbnail;
use App\Support\HomepageTeam;
use App\Support\JoinFormOptions;
use App\Support\ServiceSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;

class HomeController extends Controller
{
    public function __invoke(HomepageTeam $team): View
    {
        $now = now()->toImmutable()->setTimezone(config('app.timezone'));
        // One branches query feeds the churches list, the churches count, and the main branch.
        $churches = Branch::query()->orderByDesc('is_main')->orderBy('name')->get();
        $branch = $churches->first(fn (Branch $church) => $church->is_main);

        $occurrences = $branch ? UpcomingServices::forBranch($branch, 4, $now) : collect();
        $schedule = ServiceSchedule::build($occurrences, $now, $branch);

        // Gallery is intentionally not branch-filtered in Phase 1 (see brain Backlog).
        $thumbnails = GalleryThumbnail::index(); // one cached list for all photos
        $galleryImages = GalleryImage::query()
            ->published()
            ->whereNotNull('path')
            ->limit(12)
            ->get()
            ->filter(fn (GalleryImage $image) => $image->url !== null)
            ->map(fn (GalleryImage $image) => [
                'url' => $image->url,
                'thumb' => Arr::first(GalleryThumbnail::variants($image->path, $thumbnails)),
                'srcset' => collect(GalleryThumbnail::variants($image->path, $thumbnails))->map(fn (string $url, int $width) => "{$url} {$width}w")->implode(', '),
                // Never empty: alt text, then the title, then a generic label (keeps aria-labels readable).
                'alt' => trim((string) $image->alt_text) ?: trim((string) $image->title) ?: 'Audio Ministry photo',
                'title' => $image->title,
                'placeholder' => $image->isPlaceholder(),
            ])
            ->values();

        // One query: every church's active services for the join form; the main branch's count comes from the same list.
        $joinServices = JoinFormOptions::services();
        $servicesPerWeek = $branch ? collect($joinServices)->where('branch_id', $branch->id)->count() : 0;

        // One cheap query: public, live, pinned first (branch names come from $churches).
        $announcements = Announcement::query()->live()->publicSite()->with('branch:id,name')->ordered()->limit(3)->get();

        // Never let stories break the homepage (for example, before the migration has run on a new deploy).
        try {
            $memberStories = MemberStory::query()->published()->limit(6)->get(['id', 'name', 'role_label', 'quote']);
        } catch (\Throwable $e) {
            report($e);
            $memberStories = collect();
        }

        return view('welcome', [
            'memberStories' => $memberStories,
            'announcements' => $announcements,
            'servicesPerWeek' => $servicesPerWeek,
            'churches' => $churches,
            'joinServices' => $joinServices,
            'branch' => $branch,
            'schedule' => $schedule,
            'nextService' => ServiceSchedule::nextOccurrence($schedule['weekly'], $now),
            'nextServiceSlots' => ServiceSchedule::slots($schedule['weekly']),
            'galleryImages' => $galleryImages,
            'teamMembers' => $team->members(),
        ]);
    }
}
