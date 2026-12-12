<?php

namespace App\Services;

use App\Enums\HeardFrom;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\ReportFilter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Recruiting numbers for the Reports page: applications in the period, how people heard about the ministry,
 * who invited the most, and how many were approved. Branch scoping comes from JoinApplication::visibleTo().
 */
class RecruitingReport
{
    /**
     * @return array{total: int, approved: int, rejected: int, pending: int, rate: ?int,
     *     months: Collection<int, array{label: string, count: int}>,
     *     heard: Collection<int, array{label: string, count: int}>,
     *     inviters: Collection<int, array{name: string, count: int, approved: int}>}
     */
    public function for(User $viewer, ReportFilter $filter): array
    {
        $apps = JoinApplication::query()
            ->visibleTo($viewer)
            ->when($filter->branchId !== null && $viewer->hasRole('super-admin'), fn ($q) => $q->where('branch_id', $filter->branchId))
            ->whereBetween('created_at', [$filter->from, $filter->to])
            ->get(['id', 'status', 'heard_from', 'referred_by_user_id', 'created_at']);

        $approved = $apps->where('status', JoinApplication::STATUS_APPROVED)->count();
        $rejected = $apps->where('status', JoinApplication::STATUS_REJECTED)->count();
        $tz = config('app.timezone');

        $months = $apps
            ->groupBy(fn (JoinApplication $a) => $a->created_at->copy()->timezone($tz)->format('Y-m'))
            ->sortKeys()
            ->map(fn (Collection $group, string $month) => ['label' => CarbonImmutable::createFromFormat('!Y-m', $month)->format('F Y'), 'count' => $group->count()])
            ->values();

        $heard = $apps
            ->groupBy(fn (JoinApplication $a) => (string) $a->heard_from)
            ->map(fn (Collection $group, string $value) => [
                'label' => HeardFrom::tryFrom($value)?->label() ?? __('roster.recruiting.not_answered'),
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values();

        $invited = $apps->whereNotNull('referred_by_user_id')->groupBy('referred_by_user_id');
        $names = User::query()->whereIn('id', $invited->keys())->pluck('name', 'id');

        $inviters = $invited
            ->map(fn (Collection $group, $userId) => [
                'name' => (string) ($names[$userId] ?? __('roster.recruiting.removed_member')),
                'count' => $group->count(),
                'approved' => $group->where('status', JoinApplication::STATUS_APPROVED)->count(),
            ])
            ->sortByDesc('count')
            ->take(5)
            ->values();

        return [
            'total' => $apps->count(),
            'approved' => $approved,
            'rejected' => $rejected,
            'pending' => $apps->where('status', JoinApplication::STATUS_PENDING)->count(),
            'rate' => $approved + $rejected > 0 ? (int) round($approved / ($approved + $rejected) * 100) : null,
            'months' => $months,
            'heard' => $heard,
            'inviters' => $inviters,
        ];
    }
}
