<?php

namespace App\Providers;

use App\Contracts\ScheduleRenderer;
use App\Http\Middleware\FilamentAuthenticateSession;
use App\Http\Middleware\SetUserLocale;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\MemberUnavailability;
use App\Models\ThankYouNote;
use App\Models\User;
use App\Services\DompdfScheduleRenderer;
use App\Services\PracticeSongs;
use App\Services\SignedInDevices;
use App\Services\UnavailableScheduleRenderer;
use App\Support\Input;
use App\Support\LiveNotices;
use App\Support\PhotoReminder;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use Minishlink\WebPush\WebPush;
use NotificationChannels\WebPush\WebPushChannel;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Schedule PDF (roster export): dompdf when the package is installed, otherwise a plain "not set up yet" message.
        $this->app->bind(ScheduleRenderer::class, fn () => class_exists('Barryvdh\DomPDF\Facade\Pdf')
            ? new DompdfScheduleRenderer
            : new UnavailableScheduleRenderer);

        // Same checks as before, plus devices the user chose to keep signed in after a password change (App\Support\KeptSessions).
        $this->app->bind(AuthenticateSession::class, \App\Http\Middleware\AuthenticateSession::class);
        $this->app->bind(\Filament\Http\Middleware\AuthenticateSession::class, FilamentAuthenticateSession::class);
    }

    /**
     * Phone messages (App\Services\PhonePush): the webpush package builds its HTTP client without `webpush.client_options`, so one slow push
     * service could hold a queue worker. Made here with a short timeout and no redirects; Http::fake() still works.
     */
    private function bindPushClient(): void
    {
        $this->app->when(WebPushChannel::class)->needs(WebPush::class)->give(fn () => (new WebPush(
            ['VAPID' => [
                'subject' => config('webpush.vapid.subject') ?: config('app.url'),
                'publicKey' => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ]],
            [],
            new Client(['handler' => Http::withOptions([])->buildHandlerStack()] + config('webpush.client_options')),
            new HttpFactory,
            new HttpFactory,
        ))->setReuseVAPIDHeaders(true)->setAutomaticPadding(config('webpush.automatic_padding')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // After the package's own binding, so this one counts.
        $this->bindPushClient();

        // Livewire's own upload cap is 12 MB; practice songs (PracticeSongResource) take up to 25 MB. Each field keeps its own maxSize.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.PracticeSongs::MAX_KB]]);

        // Last sign-in, for the monthly "members we have not seen" list (App\Services\QuietMembers). A plain update, so no model events run.
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                User::query()->whereKey($event->user->getKey())->update(['last_seen_at' => now()]);
                // No profile photo yet: one in-app notice that leads to Profile.
                PhotoReminder::notifyOnce($event->user);
                // A fresh sign-in is never caught by an earlier "Sign out all other devices".
                SignedInDevices::markLogin(request());
            }
        });

        // Log out takes this browser off "Where you're signed in".
        Event::listen(Logout::class, function (Logout $event) {
            SignedInDevices::forgetCurrent(request(), $event->user);
        });

        // Livewire (Filament) requests keep the account language (Settings > Language).
        Livewire::addPersistentMiddleware([SetUserLocale::class]);

        $proxies = config('ministry.trusted_proxies');
        if (filled($proxies)) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        Password::defaults(fn () => Password::min((int) config('ministry.password_min'))->letters()->numbers());

        RateLimiter::for('password-change', fn (Request $request) => Limit::perMinutes(10, 5)->by('password-change:'.$request->user()?->id));

        // Per email+IP so people sharing one church IP do not lock each other out,
        // plus a looser IP-only ceiling against floods.
        RateLimiter::for('auth-attempts', fn (Request $request) => [
            Limit::perMinute(5)->by('email:'.Input::loginThrottleKey($request->input('email'), $request->ip())),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);

        // Forgot password: 3 reset emails an hour per address (lowercased, accents folded). Over the limit the form gives the
        // same "if that email is registered" answer and sends nothing, so it never leaks a 429 per address.
        RateLimiter::for('password-reset-email', fn (Request $request) => Limit::perHour(3)
            ->by('password-reset-email:'.Input::resetEmailThrottleKey($request->input('email')))
            ->response(fn () => back()->with('status', __('If that email is registered, we sent a link to reset the password.'))));

        // Public join form: a few submits per minute per IP. The daily cap on staff emails
        // lives in JoinApplicationController (only real new applications count toward it).
        RateLimiter::for('join-form', fn (Request $request) => Limit::perMinute(5)->by('join:'.$request->ip()));

        // Recovery email routes (add, resend, skip), per signed-in user.
        RateLimiter::for('recovery-email', fn (Request $request) => Limit::perMinute(6)->by('recovery-email:'.$request->user()?->id));

        // Live notification pop-up polling (every 20s = 3 a minute), per signed-in user.
        RateLimiter::for('live-notices', fn (Request $request) => Limit::perMinute(12)->by('live-notices:'.$request->user()?->id));

        // Android app (routes/app.php). Many members share one church IP and ask at the same time, so the tight limit is per key and the
        // one per IP only stops floods. Connecting has no key yet; its codes are too long to guess.
        RateLimiter::for('app-pair', fn (Request $request) => Limit::perMinute(60)->by('app-pair:'.$request->ip()));
        RateLimiter::for('app-phone', fn (Request $request) => [
            Limit::perMinute(20)->by('app-phone-key:'.hash('sha256', $request->bearerToken() ?? 'none:'.$request->ip())),
            Limit::perMinute(600)->by('app-phone-ip:'.$request->ip()),
        ]);

        // App version check (no key): every phone asks on opening, and a whole church can share one IP.
        RateLimiter::for('app-version', fn (Request $request) => Limit::perMinute(300)->by('app-version:'.$request->ip()));

        // Bell data for the member navbar only (never runs for guests or public pages).
        View::composer('components.notification-bell', function ($view) {
            $user = auth()->user();

            if (! $user) {
                return;
            }

            // Same per-request read as the live pop-up (x-live-notices), so the page pays 2 queries once.
            $page = app(LiveNotices::class)->page($user);

            $view->with([
                'latest' => $page['latest'],
                'unreadCount' => $page['unread'],
            ]);
        });

        // Gate::before runs ahead of every Policy: super-admin is allowed everything, except personal member actions
        // (answering, swapping or covering someone's duty, own availability). For those the Policy decides, so a
        // super-admin cannot act as another member. Returning null for everyone else lets their Policy decide.
        Gate::before(function (User $user, string $ability, array $arguments = []) {
            if (! $user->hasRole('super-admin')) {
                return null;
            }

            $subject = $arguments[0] ?? null;
            $is = fn (string $model) => $subject instanceof $model || $subject === $model;

            $personal = ($is(DutyAssignment::class) && in_array($ability, ['respond', 'offerSwap'], true))
                || ($is(DutySwap::class) && in_array($ability, ['claim', 'cancel'], true))
                || ($is(ThankYouNote::class) && in_array($ability, ['create', 'delete'], true))
                || $is(MemberUnavailability::class);

            return $personal ? null : true;
        });

        // Admin "View site as visitor" mode (App\Support\SitePreview): panel admins only.
        Gate::define('preview-site', fn (User $user) => $user->hasAdminAccess());
    }
}
