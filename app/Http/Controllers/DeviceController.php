<?php

namespace App\Http\Controllers;

use App\Models\UserDevice;
use App\Services\SignedInDevices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Where you're signed in" on Profile: sign out one device, or every device but this one. */
class DeviceController extends Controller
{
    public function __construct(private readonly SignedInDevices $devices) {}

    public function destroy(Request $request, UserDevice $device): RedirectResponse
    {
        // Someone else's device, or this one (which signs out with Log out): not found.
        abort_unless($device->user_id === $request->user()->getKey() && $device->revoked_at === null, 404);
        abort_if($device->key === SignedInDevices::currentKey($request), 404);

        $this->devices->signOut($device);

        return redirect()->to(route('profile.edit').'#devices')->with('status', 'device-signed-out');
    }

    public function signOutOthers(Request $request): RedirectResponse
    {
        $this->devices->signOutOthers($request, $request->user());

        return redirect()->to(route('profile.edit').'#devices')->with('status', 'devices-signed-out');
    }
}
