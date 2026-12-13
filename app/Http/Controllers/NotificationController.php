<?php

namespace App\Http\Controllers;

use App\Filament\Pages\Reports;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Filament\Resources\Supplies\SupplyResource;
use App\Http\Requests\LiveNoticesRequest;
use App\Support\LiveNotices;
use App\Support\SafeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
            'hasUnread' => $request->user()->unreadNotifications()->exists(),
        ]);
    }

    /** Live pop-up check (polled by x-live-notices): unread count + notifications newer than "after". */
    public function live(LiveNoticesRequest $request, LiveNotices $notices): JsonResponse
    {
        return response()->json($notices->since($request->user(), $request->validated('after')));
    }

    /** The same from a phone message, which can only open a link (App\Services\PhonePush). Signed out: login first, then here. */
    public function open(Request $request, string $id): RedirectResponse
    {
        return $this->read($request, $id);
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? $this->pageFor($notification->data);

        return redirect()->to($this->safeUrl($url) ?? route('dashboard'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back(fallback: route('notifications.index'));
    }

    /**
     * Alerts saved without a link open the same page as their email (built now, so the host is never stale).
     * Covers alerts already in the bell too. Duty alerts have no row here: their page is the dashboard.
     */
    private function pageFor(array $data): ?string
    {
        return match ($data['type'] ?? null) {
            'join_application' => is_numeric($data['application_id'] ?? null)
                ? JoinApplicationResource::getUrl('view', ['record' => (int) $data['application_id']], isAbsolute: false, panel: 'admin')
                : null,
            'supply_low' => SupplyResource::getUrl(isAbsolute: false, panel: 'admin'),
            'quiet_members' => Reports::getUrl(isAbsolute: false, panel: 'admin'),
            default => null,
        };
    }

    /** Only same-app URLs (App\Support\SafeUrl). */
    private function safeUrl(mixed $url): ?string
    {
        return SafeUrl::sameSite($url);
    }
}
