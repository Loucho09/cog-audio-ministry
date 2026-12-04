<?php

namespace App\Http\Controllers;

use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Http\Requests\LiveNoticesRequest;
use App\Support\LiveNotices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? $this->joinApplicationUrl($notification->data);

        return redirect()->to($this->safeUrl($url) ?? route('dashboard'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back(fallback: route('notifications.index'));
    }

    /** Join application rows link to the application in the admin panel (built now, so the host is never stale). */
    private function joinApplicationUrl(array $data): ?string
    {
        if (($data['type'] ?? null) !== 'join_application' || ! is_numeric($data['application_id'] ?? null)) {
            return null;
        }

        return JoinApplicationResource::getUrl('view', ['record' => (int) $data['application_id']], isAbsolute: false, panel: 'admin');
    }

    /** Only same-app URLs: a relative path (not protocol-relative) or one under APP_URL. */
    private function safeUrl(mixed $url): ?string
    {
        if (! is_string($url) || $url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) {
            return null;
        }

        if (preg_match('#^/(?![/\\\\])#', $url)) {
            return $url;
        }

        $base = rtrim((string) config('app.url'), '/');

        if ($base !== '' && (Str::startsWith($url, $base.'/') || $url === $base)) {
            return $url;
        }

        return null;
    }
}
