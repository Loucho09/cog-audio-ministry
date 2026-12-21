<?php

namespace App\Http\Controllers;

use App\Filament\Pages\Guides;
use App\Support\AdminTutorials;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The admin learning center's saves (App\Support\AdminTutorials, resources/js/admin-learn.js). Every call works on the signed-in admin's
 * own progress only; there is no way to name another admin.
 */
class AdminLearnController extends Controller
{
    /** A step was shown (Next, Back, Skip step) or the last one was finished. $tutorial is a tutorial key or "<tutorial>.<chapter>". */
    public function progress(Request $request, string $tutorial): JsonResponse
    {
        $user = $request->user();
        abort_unless(AdminTutorials::unitExists($tutorial), 404);
        abort_unless(AdminTutorials::unitAvailable($user, $tutorial), 403);

        $data = $request->validate([
            'step' => ['required', 'integer', 'min:0', 'max:100'],
            'total' => ['required', 'integer', 'min:1', 'max:100'],
            'done' => ['sometimes', 'boolean'],
            'restart' => ['sometimes', 'boolean'],
        ]);

        $row = AdminTutorials::record($user, $tutorial, (int) $data['step'], (int) $data['total'], (bool) ($data['done'] ?? false), (bool) ($data['restart'] ?? false));
        $summary = AdminTutorials::summary($user);

        return response()->json([
            'percent' => $row->percent(),
            'completed' => $row->completed_at !== null,
            'overall' => AdminTutorials::overall($summary),
            'finished' => count(array_filter($summary, fn ($item) => $item['status'] === 'completed')),
            'count' => count($summary),
        ]);
    }

    /** The first-visit welcome: "Start guided tour" or "Explore on my own". Either way it does not show again. */
    public function welcome(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasAdminAccess(), 403);
        if ($user->admin_welcome_at === null) {
            $user->forceFill(['admin_welcome_at' => now()])->save();
        }

        $first = AdminTutorials::allUnits($user)[0] ?? null;
        if ($request->boolean('start') && $first !== null) {
            return redirect()->to(AdminTutorials::unitUrl($first, ['from' => 'start', 'chain' => 'next']));
        }

        return redirect()->to(url('/admin'));
    }

    /** Restart all: go through every page and chapter again from the first. Finished tutorials stay finished (their history is kept). */
    public function restartAll(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasAdminAccess(), 403);
        $user->tutorialProgress()->whereNull('completed_at')->update(['step' => 0, 'furthest' => 0]);
        $user->tutorialProgress()->whereNotNull('completed_at')->update(['step' => 0]);

        $first = AdminTutorials::allUnits($user)[0] ?? null;

        return $first === null
            ? redirect()->to(Guides::getUrl())
            : redirect()->to(AdminTutorials::unitUrl($first, ['from' => 'start', 'chain' => 'every']));
    }
}
