<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Users\UserResource;
use App\Support\HomeRedirect;
use App\Support\SignInAs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Back to my account" from the Signed in as banner. */
class SignInAsController extends Controller
{
    public function back(Request $request): RedirectResponse
    {
        $admin = SignInAs::stop($request);

        return $admin === null
            ? redirect()->to(HomeRedirect::url($request->user()))
            : redirect()->to(UserResource::getUrl('index'));
    }
}
