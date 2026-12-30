<?php

namespace App\Http\Controllers;

use App\Actions\NotifyStaffOfJoinApplication;
use App\Http\Requests\StoreJoinApplicationRequest;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Notifications\ApplicationReceived;
use App\Support\InviterSearch;
use App\Support\JoinSharePreview;
use App\Support\Referral;
use App\Support\SitePreview;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;

class JoinApplicationController extends Controller
{
    public function create(): View
    {
        return view('join.create', [
            'branches' => Branch::orderByDesc('is_main')->orderBy('name')->get(['id', 'name']),
            'share' => JoinSharePreview::for(request()->query('ref')),
        ]);
    }

    /** Matches for "Who invited you?": short names only, after 2 letters (App\Support\InviterSearch). */
    public function inviters(Request $request): JsonResponse
    {
        $query = $request->query('q');

        return response()->json(['results' => InviterSearch::search(is_string($query) ? Str::limit($query, 60, '') : '')]);
    }

    public function store(StoreJoinApplicationRequest $request, NotifyStaffOfJoinApplication $notifyStaff, Timebox $timebox): RedirectResponse|JsonResponse
    {
        // The honeypot is handled in the form request, before validation.
        // Admin "View site" preview: the form is checked as usual, but nothing is saved or sent.
        if (SitePreview::active($request)) {
            return $request->expectsJson()
                ? response()->json([
                    'ok' => true,
                    'preview' => true,
                    'message' => SitePreview::NOTHING_SENT,
                    'first_name' => Str::before((string) $request->validated('full_name'), ' '),
                    'contact_number' => StoreJoinApplicationRequest::displayNumber($request->validated('contact_number')),
                ], 200)
                : redirect()->route('join.thanks')->with('preview_notice', SitePreview::NOTHING_SENT);
        }

        // Same minimum time for a taken and a new email, like a failed login: the answer's speed must not reveal who has an account.
        $timebox->call(fn () => $this->saveAndNotify($request, $notifyStaff), (int) config('auth.timebox_duration'));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => StoreJoinApplicationRequest::successMessage(),
                'first_name' => Str::before((string) $request->validated('full_name'), ' '),
                'contact_number' => StoreJoinApplicationRequest::displayNumber($request->validated('contact_number')),
            ], 201);
        }

        return redirect()->route('join.thanks');
    }

    private function saveAndNotify(StoreJoinApplicationRequest $request, NotifyStaffOfJoinApplication $notifyStaff): void
    {
        $email = $request->validated('email');
        $ten = $request->validated('contact_number');
        $roles = array_values($request->validated('roles'));

        // A signed invite link wins; otherwise the member picked in "Who invited you?" (App\Support\InviterSearch).
        $referrer = Referral::resolve($request->validated('ref')) ?? InviterSearch::resolve($request->validated('inviter_id'));

        // The lock stops two simultaneous submits with one email from both passing the duplicate check.
        $saved = Cache::lock('join-application:'.$email, 10)->block(5, function () use ($request, $email, $ten, $roles, $referrer) {
            if (StoreJoinApplicationRequest::emailTaken($email)) {
                return false;
            }

            $application = new JoinApplication([
                ...$request->safe()->only([
                    'full_name', 'age', 'email', 'facebook_url',
                    'branch_id', 'experience', 'available_services', 'visit_service_id', 'special_events', 'message', 'heard_from',
                ]),
                'contact_number' => StoreJoinApplicationRequest::storedNumber($ten),
                'roles' => $roles,
                'role' => $roles[0],
                'consented_at' => now(),
            ]);
            // Not mass assignable: only a valid signed invite code sets it.
            $application->referred_by_user_id = $referrer;
            $application->save();

            return $application;
        });

        // A taken email (member or pending request) gets the same thank-you as a new one, so the form never
        // reveals who has an account. Nothing is saved and nobody is emailed for it.
        if ($saved) {
            // Dispatched after the lock is released; failures are logged, never shown to the applicant.
            // Daily cap on staff emails (ministry.join_daily_limit) protects the shared mail quota. Over the cap the
            // application is still saved and shown in the admin list; only the email is skipped.
            $sent = RateLimiter::attempt('join:notify-day', (int) config('ministry.join_daily_limit'), fn () => $notifyStaff->handle($saved), 86400);

            if (! $sent) {
                Log::warning('Join staff-mail daily cap reached; application saved without email', ['id' => $saved->id]);
            }

            // "We got your application" to the applicant (brain/Features/applicant-emails.md). Never sent for a
            // taken email, so the form still reveals nothing about who has an account. Its own limits (applicantMailAllowed).
            if ($this->applicantMailAllowed($saved->email, (string) $request->ip())) {
                try {
                    Notification::route('mail', $saved->email)->notify(new ApplicationReceived($saved));
                } catch (\Throwable $e) {
                    report($e);
                }
            } else {
                Log::info('Join applicant mail limit reached; application saved without the applicant email', ['id' => $saved->id]);
            }
        }
    }

    /** Applicant mail per address: once a day. */
    public const ACK_PER_EMAIL = 1;

    /**
     * The applicant mail's limits, all apart from the staff mail cap (join:notify-day): one address, one IP and the
     * site-wide day (ministry.join_ack_daily_limit). Each counter is raised first, then compared, so two submits at
     * the same moment cannot both slip past; a refused mail may count once too often, which errs on the safe side.
     */
    private function applicantMailAllowed(string $email, string $ip): bool
    {
        $limits = [
            'join:ack-email:'.sha1(mb_strtolower($email)) => self::ACK_PER_EMAIL,
            'join:ack-ip:'.$ip => (int) config('ministry.join_ack_per_ip'),
            'join:ack-day' => (int) config('ministry.join_ack_daily_limit'),
        ];

        $allowed = true;
        foreach ($limits as $key => $max) {
            if (RateLimiter::hit($key, 86400) > $max) {
                $allowed = false;
            }
        }

        return $allowed;
    }

    public function thanks(): View
    {
        return view('join.thanks');
    }
}
