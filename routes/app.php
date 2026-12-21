<?php

use App\Http\Controllers\AlarmPhoneController;
use App\Http\Controllers\AppVersionCheckController;
use App\Http\Controllers\AppVersionController;
use App\Http\Controllers\ArrivalPhoneController;
use App\Http\Controllers\AssetLinksController;
use App\Http\Controllers\SharedSongController;
use App\Http\Middleware\NeverStore;
use Illuminate\Support\Facades\Route;

/*
| For the COG Audio Android app (brain/Features/android-app.md). Loaded in bootstrap/app.php outside the `web` group: no session, cookies or
| CSRF, only the security headers. Errors under /app are always JSON. The app sends its key as "Authorization: Bearer".
*/

Route::middleware(NeverStore::class)->prefix('app')->name('app.')->group(function () {
    Route::post('/pair', [AlarmPhoneController::class, 'pair'])->middleware('throttle:app-pair')->name('pair');
    Route::get('/duties', [AlarmPhoneController::class, 'duties'])->middleware('throttle:app-phone')->name('duties');
    // Church arrival alerts (brain/Features/arrival-alerts.md).
    Route::get('/arrival-areas', [ArrivalPhoneController::class, 'areas'])->middleware('throttle:app-phone')->name('arrival.areas');
    Route::post('/arrivals', [ArrivalPhoneController::class, 'arrived'])->middleware('throttle:app-phone')->name('arrival.store');
    // Newest app, asked by the app on opening: an older one shows "Update needed" (brain/Features/android-app.md).
    Route::get('/version', AppVersionController::class)->middleware('throttle:app-version')->name('version');
    Route::delete('/phone', [AlarmPhoneController::class, 'destroy'])->middleware('throttle:app-phone')->name('phone.destroy');
});

// App version control: must, may or need not this app update? Public, like /app/version (brain/Features/android-app.md).
Route::middleware(NeverStore::class)->get('/api/app/version-check', AppVersionCheckController::class)->middleware('throttle:app-version')->name('app.version-check');

Route::get('/.well-known/assetlinks.json', AssetLinksController::class)->name('assetlinks');

// Android "Share to COG Audio" when the phone's service worker missed it: never reads the song, only sends the member to the mixer
// (brain/Features/mixer-song-sources.md). Same address as share_target in public/app.webmanifest and in the Android app.
Route::post('/training/simulator/share', SharedSongController::class)->middleware('throttle:20,1,song-share')->name('training.simulator.share');
