<?php

namespace App\Http\Controllers;

use App\Actions\NotifyStaffOfJoinApplication;
use App\Http\Requests\StoreJoinApplicationRequest;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Support\SitePreview;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JoinApplicationController extends Controller
{
    public function create(): View
    {
        return view('join.create', [
            'branches' => Branch::orderByDesc('is_main')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreJoinApplicationRequest $request, NotifyStaffOfJoinApplication $notifyStaff): RedirectResponse|JsonResponse
    {
        // The honeypot is handled in the form request, before validation.
        // The lock stops two simultaneous submits with one email from both passing the duplicate check.
        $email = $request->validated('email');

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

        $ten = $request->validated('contact_number');
        $roles = array_values($request->validated('roles'));

        $saved = Cache::lock('join-application:'.$email, 10)->block(5, function () use ($request, $email, $ten, $roles) {
            if (StoreJoinApplicationRequest::emailTaken($email)) {
                return false;
            }

            return JoinApplication::create([
                ...$request->safe()->only([
                    'full_name', 'age', 'email', 'facebook_url',
                    'branch_id', 'experience', 'available_services', 'special_events', 'message',
                ]),
                'contact_number' => StoreJoinApplicationRequest::storedNumber($ten),
                'roles' => $roles,
                'role' => $roles[0],
                'consented_at' => now(),
            ]);
        });

        if (! $saved) {
            throw ValidationException::withMessages(['email' => StoreJoinApplicationRequest::duplicateMessage()]);
        }

        // Dispatched after the lock is released; failures are logged, never shown to the applicant.
        $notifyStaff->handle($saved);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => StoreJoinApplicationRequest::successMessage(),
                'first_name' => Str::before($saved->full_name, ' '),
                'contact_number' => StoreJoinApplicationRequest::displayNumber($ten),
            ], 201);
        }

        return redirect()->route('join.thanks');
    }

    public function thanks(): View
    {
        return view('join.thanks');
    }
}
