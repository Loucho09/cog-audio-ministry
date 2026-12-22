<?php

use App\Http\Controllers\AdminLearnController;
use App\Http\Controllers\AlarmConnectController;
use App\Http\Controllers\AnnouncementPinController;
use App\Http\Controllers\ArrivalWebController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\ChurchController;
use App\Http\Controllers\CoverApprovalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DevKitController;
use App\Http\Controllers\DutyCalendarController;
use App\Http\Controllers\DutyResponseController;
use App\Http\Controllers\DutySwapController;
use App\Http\Controllers\EquipmentLabelController;
use App\Http\Controllers\EquipmentLoanController;
use App\Http\Controllers\EquipmentScanController;
use App\Http\Controllers\EquipmentScannerController;
use App\Http\Controllers\GetAppController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JoinApplicationController;
use App\Http\Controllers\JoinPosterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PhonePushController;
use App\Http\Controllers\PracticeSongController;
use App\Http\Controllers\ProblemReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RosterBoardController;
use App\Http\Controllers\RosterEventController;
use App\Http\Controllers\RosterExportController;
use App\Http\Controllers\SecuritySettingsController;
use App\Http\Controllers\SecuritySetupController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ServiceCalendarController;
use App\Http\Controllers\ServiceSpotsController;
use App\Http\Controllers\SettingsAppController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SetupCheckController;
use App\Http\Controllers\SignInAsController;
use App\Http\Controllers\SitePreviewController;
use App\Http\Controllers\ThankYouNoteController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\VerifyCertificateController;
use App\Http\Controllers\WalkthroughController;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\MarkSitePreview;
use App\Http\Middleware\MinifyHtml;
use App\Http\Middleware\RedirectAuthenticatedFromHome;
use App\Support\Walkthrough;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Signed-in users never land on `/` (sent to their dashboard), except admins in "View site" preview.
Route::get('/', HomeController::class)->middleware([RedirectAuthenticatedFromHome::class, MinifyHtml::class])->name('home');

Route::middleware(['auth', 'can:preview-site', 'throttle:30,1,site-preview'])->group(function () {
    Route::post('/admin/preview-site', [SitePreviewController::class, 'start'])->name('site-preview.start');
    Route::post('/admin/preview-site/exit', [SitePreviewController::class, 'stop'])->name('site-preview.exit');
});

// Super-admin signed in as a branch admin: back to their own account (App\Support\SignInAs).
Route::post('/admin/sign-in-as/back', [SignInAsController::class, 'back'])->middleware(['auth', 'throttle:30,1,sign-in-as'])->name('sign-in-as.back');

// Crawler files: no session or cookies.
Route::withoutMiddleware([StartSession::class, AddQueuedCookiesToResponse::class, ShareErrorsFromSession::class, PreventRequestForgery::class, AuthenticateSession::class, EnsurePasswordChanged::class, MarkSitePreview::class, EncryptCookies::class])->group(function () {
    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
});

// Local-only preview of the simple UX kit (the controller returns 404 outside local).
Route::get('/dev/kit', DevKitController::class)->name('dev.kit');

// A member's own duties feed (App\Support\DutyCalendar): the random token is the key, so calendar apps need no login.
Route::get('/duties/calendar/{token}.ics', [DutyCalendarController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('duties.calendar');

Route::get('/services/{service}/calendar.ics', ServiceCalendarController::class)
    ->whereNumber('service')
    ->middleware('throttle:60,1')
    ->name('services.calendar');

// "Get the COG Audio app": public, no login. The app's own routes under /app/... live in routes/app.php.
Route::get('/app', GetAppController::class)->middleware('throttle:60,1')->name('app.get');

// Public recruiting and legal pages: no login, plain views.
Route::view('/serve', 'serve.show')->middleware('throttle:60,1')->name('serve');

// Public church pages, one per branch (Google search: COG Dasma, COG Trece, COG Silang, COG Jabez).
Route::get('/churches', [ChurchController::class, 'index'])->middleware(['throttle:60,1', MinifyHtml::class])->name('churches.index');
Route::get('/churches/{branch:slug}', [ChurchController::class, 'show'])->middleware(['throttle:60,1', MinifyHtml::class])->name('churches.show');
Route::view('/privacy', 'legal.privacy')->middleware('throttle:60,1')->name('privacy');
Route::view('/terms', 'legal.terms')->middleware('throttle:60,1')->name('terms');

Route::get('/join', [JoinApplicationController::class, 'create'])->name('join.create');
Route::post('/join', [JoinApplicationController::class, 'store'])->middleware('throttle:join-form')->name('join.store');
Route::get('/join/inviters', [JoinApplicationController::class, 'inviters'])->middleware('throttle:10,1')->name('join.inviters');
// Public check of a printed training certificate (TrainingCertificates::verify). Unknown and malformed codes (any characters, even slashes) look the same.
Route::get('/verify/{code}', VerifyCertificateController::class)->where('code', '.+')->middleware('throttle:20,1,certificate-verify')->name('certificates.verify');
Route::get('/join/thanks', [JoinApplicationController::class, 'thanks'])->name('join.thanks');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');
// The member pages in the menu; the member home keeps only what needs the member now.
Route::get('/my/{page}', [DashboardController::class, 'page'])->middleware(['auth', 'verified'])->whereIn('page', DashboardController::PAGES)->name('member.page');

// Virtual basic training (TrainingLessons): unknown lesson keys are a 404 from the service.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/training', [TrainingController::class, 'index'])->name('training.index');
    Route::get('/training/orientation', [TrainingController::class, 'orientation'])->name('training.orientation'); // above {lesson}
    Route::post('/training/orientation/quiz', [TrainingController::class, 'submitQuiz'])->middleware('throttle:30,1')->name('training.orientation.quiz');
    Route::post('/training/orientation/{section}/read', [TrainingController::class, 'readSection'])->middleware('throttle:30,1')->name('training.orientation.read');
    Route::get('/training/simulator', [TrainingController::class, 'simulator'])->name('training.simulator'); // above {lesson}
    // Church songs for the mixer (PracticeSongController): any signed-in account, no orientation needed to read them.
    Route::get('/training/simulator/songs', [PracticeSongController::class, 'index'])->middleware('throttle:60,1,practice-songs')->name('training.simulator.songs');
    Route::get('/training/simulator/songs/{song}/tracks/{track}', [PracticeSongController::class, 'track'])
        ->scopeBindings()->whereNumber(['song', 'track'])->middleware('throttle:240,1,practice-song-tracks')->name('training.simulator.songs.track');
    Route::get('/training/certificate', [TrainingController::class, 'certificate'])->middleware('throttle:30,1,training-certificate')->name('training.certificate'); // above {lesson}
    Route::get('/training/guide/{guide}', [TrainingController::class, 'guide'])->name('training.guide');
    Route::get('/training/{lesson}', [TrainingController::class, 'show'])->name('training.show');
    Route::post('/training/{lesson}/complete', [TrainingController::class, 'complete'])->middleware('throttle:30,1')->name('training.complete');
    Route::post('/training/{lesson}/quiz', [TrainingController::class, 'lessonQuiz'])->middleware('throttle:30,1')->name('training.quiz'); // orientation/quiz is above
});

Route::middleware(['auth', 'verified', 'throttle:30,1'])->group(function () {
    Route::post('/duties/calendar/reset', [DutyCalendarController::class, 'reset'])->name('duties.calendar.reset');
    Route::post('/duties/{assignment}/accept', [DutyResponseController::class, 'accept'])->whereNumber('assignment')->name('duties.accept');
    Route::post('/duties/{assignment}/decline', [DutyResponseController::class, 'decline'])->whereNumber('assignment')->name('duties.decline');
    Route::post('/duties/{assignment}/cover', [DutySwapController::class, 'ask'])->whereNumber('assignment')->name('swaps.ask');
    Route::post('/duties/{assignment}/swap', [DutySwapController::class, 'store'])->whereNumber('assignment')->name('swaps.store');
    Route::post('/swaps/{swap}/claim', [DutySwapController::class, 'claim'])->whereNumber('swap')->name('swaps.claim');
    Route::post('/swaps/{swap}/ask-everyone', [DutySwapController::class, 'askEveryone'])->whereNumber('swap')->name('swaps.ask-everyone');
    Route::post('/swaps/{swap}/cancel', [DutySwapController::class, 'cancel'])->whereNumber('swap')->name('swaps.cancel');
    Route::post('/events/{event}/setup-checks', SetupCheckController::class)->whereNumber('event')->name('setup-checks.toggle');
    Route::post('/availability', [AvailabilityController::class, 'store'])->name('availability.store');
    Route::delete('/availability/{unavailability}', [AvailabilityController::class, 'destroy'])->whereNumber('unavailability')->name('availability.destroy');
    // Thank-you notes (App\Services\ThankYouNotes keeps the 10-a-day limit per sender).
    Route::get('/thanks/new', [ThankYouNoteController::class, 'create'])->name('thanks.create');
    Route::post('/thanks', [ThankYouNoteController::class, 'store'])->name('thanks.store');
    Route::post('/thanks/{note}/hide', [ThankYouNoteController::class, 'hide'])->whereNumber('note')->name('thanks.hide');
    Route::delete('/thanks/{note}', [ThankYouNoteController::class, 'destroy'])->whereNumber('note')->name('thanks.destroy');
});

// Admin week board (simple duty flow). Policies check the branch; WeekBoard scopes every read.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/roster', [RosterBoardController::class, 'index'])->name('roster.board');
    Route::post('/roster/assign', [RosterBoardController::class, 'assign'])->middleware('throttle:60,1')->name('roster.assign');
    Route::post('/roster/guest', [RosterBoardController::class, 'guest'])->middleware('throttle:60,1')->name('roster.guest');
    Route::post('/roster/copy', [RosterBoardController::class, 'copy'])->middleware('throttle:10,1')->name('roster.copy');
    Route::delete('/roster/board/assignments/{assignment}', [RosterBoardController::class, 'undo'])->middleware('throttle:60,1')->name('roster.undo');
    Route::delete('/roster/seats/{assignment}', [RosterBoardController::class, 'removeSeat'])->whereNumber('assignment')->middleware('throttle:30,1')->name('roster.seats.destroy');
    Route::post('/roster/send', [RosterBoardController::class, 'send'])->middleware('throttle:10,1')->name('roster.send');
    Route::post('/roster/events', [RosterEventController::class, 'store'])->middleware('throttle:30,1')->name('roster.events.store');
    Route::delete('/roster/events/{event}', [RosterEventController::class, 'destroy'])->whereNumber('event')->middleware('throttle:30,1')->name('roster.events.destroy');
    Route::patch('/roster/events/{event}', [RosterEventController::class, 'update'])->whereNumber('event')->middleware('throttle:30,1')->name('roster.events.update');
    Route::delete('/roster/events/{event}/remove', [RosterEventController::class, 'remove'])->whereNumber('event')->middleware('throttle:30,1')->name('roster.events.remove');
    Route::post('/roster/month', [RosterEventController::class, 'createMonth'])->middleware('throttle:10,1')->name('roster.month');
    Route::post('/roster/roles', [RosterEventController::class, 'storeRole'])->middleware('throttle:30,1')->name('roster.roles.store');
    Route::post('/roster/service-spots', [ServiceSpotsController::class, 'store'])->middleware('throttle:30,1')->name('roster.service-spots.store');
    Route::post('/roster/service-spots/undo', [ServiceSpotsController::class, 'undo'])->middleware('throttle:30,1')->name('roster.service-spots.undo');
    Route::get('/roster/export/preview', [RosterExportController::class, 'preview'])->middleware('throttle:30,1')->name('roster.export.preview');
    Route::get('/roster/export/download', [RosterExportController::class, 'download'])->middleware('throttle:30,1')->name('roster.export.download');
    Route::post('/swaps/{swap}/approve', [CoverApprovalController::class, 'approve'])->whereNumber('swap')->middleware('throttle:30,1')->name('swaps.approve');
    Route::post('/announcements/{announcement}/unpin', [AnnouncementPinController::class, 'destroy'])->whereNumber('announcement')->middleware('throttle:30,1')->name('announcements.unpin');
    Route::post('/swaps/{swap}/reject', [CoverApprovalController::class, 'reject'])->whereNumber('swap')->middleware('throttle:30,1')->name('swaps.reject');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/admin/equipment/labels', EquipmentLabelController::class)->name('equipment.labels');
    Route::post('/admin/practice-songs/{song}/parts', [PracticeSongController::class, 'storePart'])->whereNumber('song')->middleware('throttle:120,1,practice-song-parts')->name('practice-songs.parts.store');
    Route::get('/admin/join-poster', JoinPosterController::class)->middleware('throttle:30,1')->name('join.poster');
    Route::get('/scan', [EquipmentScannerController::class, 'index'])->name('equipment.scanner');
    Route::post('/scan/code', [EquipmentScannerController::class, 'code'])->middleware('throttle:10,1')->name('equipment.scanner.code');
    Route::post('/equipment/loans/{loan}/remind', [EquipmentLoanController::class, 'remind'])->whereNumber('loan')->middleware('throttle:30,1')->name('equipment.loans.remind');
    Route::get('/e/{item:qr_token}', [EquipmentScanController::class, 'show'])->name('equipment.scan');
    Route::post('/e/{item:qr_token}/borrow', [EquipmentScanController::class, 'borrow'])->middleware('throttle:20,1')->name('equipment.borrow');
    Route::post('/e/{item:qr_token}/return', [EquipmentScanController::class, 'return'])->middleware('throttle:20,1')->name('equipment.return');
    Route::post('/e/{item:qr_token}/check', [EquipmentScanController::class, 'check'])->middleware('throttle:20,1')->name('equipment.check');
});

// The Android app opens this page to connect its duty alarm. What the app itself calls is in routes/app.php.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/alarm/connect', [AlarmConnectController::class, 'show'])->name('alarm.connect');
    Route::post('/alarm/connect', [AlarmConnectController::class, 'store'])->middleware('throttle:10,1,alarm-connect')->name('alarm.connect.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/live', [NotificationController::class, 'live'])->middleware('throttle:live-notices')->name('notifications.live');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->middleware('throttle:30,1,notices')->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->middleware('throttle:30,1,notices')->name('notifications.read');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->middleware('throttle:30,1,notices')->name('notifications.open');
    Route::post('/phone-push', [PhonePushController::class, 'store'])->middleware('throttle:10,1,phone-push')->name('phone-push.store');
    Route::delete('/phone-push', [PhonePushController::class, 'destroy'])->middleware('throttle:10,1,phone-push')->name('phone-push.destroy');
    Route::post('/phone-push/test', [PhonePushController::class, 'test'])->middleware('throttle:5,1,phone-push-test')->name('phone-push.test');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:password-change')->name('profile.update');
    // Sign-in email change (AccountSecurity::requestEmailChange): the signed link from the new address, and cancel.
    Route::get('/profile/email/confirm/{user}/{hash}', [ProfileController::class, 'confirmEmail'])->whereNumber('user')->middleware(['signed', 'throttle:6,1'])->name('profile.email.confirm');
    Route::delete('/profile/email/pending', [ProfileController::class, 'cancelEmailChange'])->middleware('throttle:10,1,email-change')->name('profile.email.cancel');
    Route::patch('/profile/notifications', [ProfileController::class, 'updateNotifications'])->middleware('throttle:30,1')->name('profile.notifications.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->middleware('throttle:10,1,profile-photo')->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->middleware('throttle:10,1,profile-photo')->name('profile.photo.destroy');
    Route::post('/profile/devices/sign-out-others', [DeviceController::class, 'signOutOthers'])->middleware('throttle:10,1,profile-devices')->name('profile.devices.others');
    Route::delete('/profile/devices/{device}', [DeviceController::class, 'destroy'])->middleware('throttle:10,1,profile-devices')->name('profile.devices.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:password-change')->name('profile.destroy');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [SettingsController::class, 'update'])->middleware('throttle:30,1')->name('settings.update');
    Route::patch('/settings/phone', [SettingsController::class, 'updatePhone'])->middleware('throttle:30,1,phone')->name('settings.phone.update');
    Route::get('/settings/app', SettingsAppController::class)->name('settings.app');
    Route::patch('/settings/arrival-alerts', [SettingsController::class, 'updateArrivalAlerts'])->middleware('throttle:30,1,arrival')->name('settings.arrival.update');
    Route::post('/arrival', ArrivalWebController::class)->middleware('throttle:20,1,arrival-web')->name('arrival.web');
    // Admin learning center (App\Support\AdminTutorials): each admin saves only their own progress.
    Route::post('/admin-learn/welcome', [AdminLearnController::class, 'welcome'])->middleware('throttle:20,1,admin-learn')->name('admin-learn.welcome');
    Route::post('/admin-learn/restart-all', [AdminLearnController::class, 'restartAll'])->middleware('throttle:20,1,admin-learn')->name('admin-learn.restart-all');
    Route::post('/admin-learn/{tutorial}/progress', [AdminLearnController::class, 'progress'])->middleware('throttle:120,1,admin-learn-step')->name('admin-learn.progress');
    Route::post('/walkthrough/{tour}/done', WalkthroughController::class)->whereIn('tour', Walkthrough::TOURS)->middleware('throttle:20,1,walkthrough')->name('walkthrough.done');
    Route::patch('/settings/facebook', [SettingsController::class, 'updateFacebook'])->middleware('throttle:30,1,facebook')->name('settings.facebook.update');
    Route::get('/report-problem', [ProblemReportController::class, 'create'])->name('problem-report.create');
    Route::post('/report-problem', [ProblemReportController::class, 'store'])->middleware('throttle:5,10,problem-report')->name('problem-report.store');
    Route::get('/my-reports', [ProblemReportController::class, 'index'])->name('problem-report.index');
    Route::get('/my-reports/{report}', [ProblemReportController::class, 'show'])->whereNumber('report')->name('problem-report.show');
    Route::post('/my-reports/{report}/reopen', [ProblemReportController::class, 'reopen'])->whereNumber('report')->middleware('throttle:10,10,problem-report-reopen')->name('problem-report.reopen');
    Route::post('/settings/recovery-email', [SecuritySettingsController::class, 'update'])->middleware('throttle:recovery-email')->name('settings.recovery-email.update');
});

// "Secure your account" steps (brain/Features/recovery-email.md). The EnsurePasswordChanged middleware lets these through.
Route::middleware('auth')->prefix('security/setup')->name('security.setup')->group(function () {
    Route::get('/', [SecuritySetupController::class, 'show']);
    Route::post('/password', [SecuritySetupController::class, 'password'])->middleware('throttle:password-change')->name('.password');
    Route::post('/recovery-email', [SecuritySetupController::class, 'recovery'])->middleware('throttle:recovery-email')->name('.recovery');
    Route::post('/resend', [SecuritySetupController::class, 'resend'])->middleware('throttle:recovery-email')->name('.resend');
    Route::post('/skip', [SecuritySetupController::class, 'skip'])->middleware('throttle:recovery-email')->name('.skip');
});

// Verify link from the email: works signed in or out (the signed URL carries the account id).
Route::get('/security/recovery-email/verify/{user}/{hash}', [SecuritySetupController::class, 'verify'])
    ->whereNumber('user')->middleware(['signed', 'throttle:6,1'])->name('security.recovery.verify');

require __DIR__.'/auth.php';
