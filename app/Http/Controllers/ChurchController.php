<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Public church pages: one per branch in the branches table, so Google finds each church the ministry serves. */
class ChurchController extends Controller
{
    public function index(): View
    {
        return view('churches.index', ['churches' => $this->churches()]);
    }

    public function show(Branch $branch): View
    {
        $churches = $this->churches();

        return view('churches.show', [
            'church' => $branch,
            'others' => $churches->reject(fn (Branch $church) => $church->is($branch))->values(),
            'services' => $branch->activeServices()->get()
                ->filter(fn (Service $service) => $service->ends_on === null || $service->ends_on->isFuture() || $service->ends_on->isToday())
                ->map(fn (Service $service) => [
                    'name' => $service->name,
                    'day' => Carbon::create()->startOfWeek(Carbon::SUNDAY)->addDays((int) $service->day_of_week)->format('l'),
                    'time' => rescue(fn () => Carbon::createFromTime(...$service->startTimeParts())->format('g:i A'), null, false),
                ])->filter(fn (array $row) => $row['time'] !== null)->values(),
        ]);
    }

    /** @return Collection<int, Branch> Main church first, then by name (same order as the homepage). */
    private function churches(): Collection
    {
        return Branch::query()->orderByDesc('is_main')->orderBy('name')->get();
    }
}
