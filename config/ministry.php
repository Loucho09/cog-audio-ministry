<?php

/*
|--------------------------------------------------------------------------
| Ministry details
|--------------------------------------------------------------------------
|
| Contact details and feature flags for the public site. Views read these
| values; never hardcode them in Blade. Empty values are null and the
| matching link/section is hidden until the owner fills it in.
|
*/

// Keep only https:// URLs. Anything else (javascript:, http:, typos) becomes null.
$httpsUrl = static function (?string $url): ?string {
    $url = trim((string) $url);

    return str_starts_with($url, 'https://') ? $url : null;
};

// Keep only a valid email address. Anything else becomes null.
$validEmail = static function (?string $email): ?string {
    $email = trim((string) $email);

    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
};

return [

    // Shortest allowed password. One source for the rule (AppServiceProvider) and every message that mentions it.
    'password_min' => 10,

    // Send the one "add your profile photo" notice on the next page visit too, not only at sign-in (NotifyMissingPhoto).
    // Off in the test suite so other tests' alert counts stay as they were; its own tests turn it on.
    'photo_notice_on_visit' => (bool) env('PHOTO_NOTICE_ON_VISIT', true),

    // "Where you're signed in" on Profile (App\Services\SignedInDevices). Off only in tests that count queries.
    'device_list' => (bool) env('DEVICE_LIST', true),

    'name' => env('MINISTRY_NAME', 'COG Audio Ministry'),

    'subheader' => env('MINISTRY_SUBHEADER', 'Dasmariñas'),

    // The site's address before the move to its own domain. Links to it are forwarded to APP_URL
    // (App\Http\Middleware\ForwardOldAddress). Host name only; empty turns the forwarding off.
    'old_host' => env('MINISTRY_OLD_HOST', 'cogaudioministry.laravel.cloud'),

    'tagline' => env('MINISTRY_TAGLINE', 'Serving together with heart and harmony.'),

    // Theme verse, as used on the ministry's Facebook page. Shown in the hero; hidden if the text is empty.
    'verse' => [
        'text' => env('MINISTRY_VERSE_TEXT', 'Praise our God, all peoples, let the sound of his praise be heard.'),
        'reference' => env('MINISTRY_VERSE_REFERENCE', 'Psalm 66:8 (NIV)'),
    ],

    // Homepage hero verse (immersive design, brain/Decisions/homepage-immersive-3d.md). Hidden if the text is empty.
    'hero_verse' => [
        'text' => env('MINISTRY_HERO_VERSE_TEXT', 'Let everything that has breath praise the Lord.'),
        'reference' => env('MINISTRY_HERO_VERSE_REFERENCE', 'Psalm 150:6 (NIV)'),
    ],

    // Immersive design verses: the Word (About) and Hearing homepage chapters, and the login page.
    'scripture' => [
        'word' => ['text' => 'In the beginning was the Word, and the Word was with God, and the Word was God.', 'reference' => 'John 1:1'],
        'hearing' => ['text' => 'Faith comes from hearing the message.', 'reference' => 'Romans 10:17'],
        // Login page (decorative, beside the form on PC; hidden on phones).
        'login' => ['text' => 'Sing to him a new song; play skillfully, and shout for joy.', 'reference' => 'Psalm 33:3'],
    ],

    // An empty or non-https env value falls back to the ministry's page, so the link never goes missing.
    'facebook_url' => $httpsUrl(env('MINISTRY_FACEBOOK_URL')) ?? 'https://www.facebook.com/COGAudioDasma',

    // Where the hero "WATCH" link goes while a service is live. Defaults to the Facebook page.
    'livestream_url' => $httpsUrl(env('MINISTRY_LIVESTREAM_URL')) ?? $httpsUrl(env('MINISTRY_FACEBOOK_URL')) ?? 'https://www.facebook.com/COGAudioDasma',

    'email' => $validEmail(env('MINISTRY_EMAIL', 'cogdasmaaudio@gmail.com')),

    // Opens a chat with the Facebook page above. An empty or non-https env value falls back to it.
    'messenger_url' => $httpsUrl(env('MINISTRY_MESSENGER_URL')) ?? 'https://m.me/COGAudioDasma',

    // COG Dasma's address, the same as on /churches (BranchSeeder). An empty env value uses it too, so Contact, its map,
    // the footer and "Get directions" always have it. If the church moves, change it here and in Filament > Branches.
    'address' => env('MINISTRY_ADDRESS') ?: 'Marilag Subdivision, Aguinaldo Hwy, Dasmariñas, 4114 Cavite',

    // Max branch-admin accounts per branch. 'default' applies unless the branch slug
    // is listed under 'branches'. Change here; no code change needed.
    'branch_admin_limit' => [
        'default' => 1,
        'branches' => ['dasma' => 2],
    ],

    // Sunday AM services run 7:30 AM-1:30 PM, PM services 3:30-7:30 PM.
    // Events starting at or after this time (24h, app timezone) count as PM for availability.
    'duty_pm_starts_at' => '15:00',

    // Duty card: members are asked to arrive this many minutes before the service starts.
    'duty_arrive_minutes_before' => 30,

    // Duty reminders (hours before the event starts): the "tomorrow" reminder and the "soon" reminder.
    'reminders' => ['day_before_hours' => 24, 'soon_hours' => 2],

    // Join form: most new applications per day (site-wide) that email staff. Each one emails every
    // super-admin, the branch's admins and the inbox, so this keeps join mail well inside the shared
    // daily mail quota (see SPENDING-LIMITS.md). Over the cap, applications are still saved and shown
    // in the admin list; only the email is skipped. Empty or 0 uses the default.
    'join_daily_limit' => ((int) env('JOIN_DAILY_LIMIT')) > 0 ? (int) env('JOIN_DAILY_LIMIT') : 30,

    // Join form: most "we got your application" emails to applicants per day (site-wide), kept apart from the
    // staff cap above so one cannot use up the other. Each address and each IP also has its own small daily
    // limit (JoinApplicationController). Empty or 0 uses the default.
    'join_ack_daily_limit' => ((int) env('JOIN_ACK_DAILY_LIMIT')) > 0 ? (int) env('JOIN_ACK_DAILY_LIMIT') : 30,

    // Join form: most applicant emails a day from one IP address. Without TRUSTED_PROXIES every visitor shares the
    // proxy's address, and a sign-up drive on church wifi shares one too, so raise it for those days. Empty or 0 uses the default.
    'join_ack_per_ip' => ((int) env('JOIN_ACK_PER_IP')) > 0 ? (int) env('JOIN_ACK_PER_IP') : 5,

    // Join form: the branch label to show for a branch slug (others use the branch name).
    'join_branch_labels' => ['dasma' => 'Dasma · Marilag'],

    // Church pages (/churches/{slug}, App\Support\ChurchPages): the town from each branch's address and the short names
    // people search for. Only branches in the branches table get a page; a branch missing here shows its name only.
    'church_pages' => [
        'dasma' => ['city' => 'Dasmariñas', 'also' => ['COG Dasma', 'Church of God Dasmariñas']],
        'trece' => ['city' => 'Trece Martires City', 'also' => ['COG Trece Martires', 'Church of God Trece Martires']],
        'silang' => ['city' => 'Silang', 'also' => ['Church of God Silang']],
        'jabez' => ['city' => 'Dasmariñas', 'also' => ['Church of God Jabez']],
    ],

    // Google Search Console "HTML tag" verification code (only the content value). Empty adds no tag.
    // Google Search Console's HTML-tag code for cogaudioministry.online. It is public (it shows in every page's head),
    // so it lives here and works even when the Laravel Cloud variable is missing; the variable still overrides it.
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION') ?: 'e0dlvInOpnUuuPiBKJJUkYD8qqZ31Hqb_1PYVvRj0zk',

    // Vision and mission in the owner's own words (About section). Override in .env if they change.
    'vision' => env('MINISTRY_VISION') ?: 'We envision an atmosphere of excellent worship by enhancing ears to become sensitive with hearts fully committed and passionate in producing heavenly sound.',
    'mission' => env('MINISTRY_MISSION') ?: 'To enhance the worship experience of the congregation by providing quality and excellent sound.',

    // TODO: owner to provide the number of years serving. Null hides the stat.
    'years_serving' => ((int) env('MINISTRY_YEARS_SERVING')) > 0 ? (int) env('MINISTRY_YEARS_SERVING') : null,

    // Each branch's service slots, by branch slug, as the Audio Head gave them (2026-12-13). They are the quick picks for
    // "Slot" when adding an event, and name the columns of a Sunday's weekly services on the downloaded schedule
    // (App\Support\BranchSlots). A branch not listed here keeps the general picks and the automatic MAIN/MID names.
    'branch_slots' => [
        'jabez' => ['Whole day'],
        'trece' => ['AM', 'PM'],
        'silang' => ['AM', 'PM'],
        'dasma' => ['Main slot', 'Mid slot'],
    ],

    // Ministries that can host a "Ministry event" on the roster (Filament "Hosted by" select).
    // TODO: owner to confirm the real ministry list
    'host_ministries' => ['Youth', "Women's", "Men's", 'Kids', 'Music', 'Other'],

    // The COG Audio Android app (App\Support\AndroidApp). The package name can never change.
    // cert_sha256: SHA-256 fingerprint of the signing key, more than one with commas. Empty = /.well-known/assetlinks.json is a 404.
    'android' => [
        'package' => 'online.cogaudioministry.app',
        'scheme' => 'cogaudio',
        'cert_sha256' => env('ANDROID_CERT_SHA256'),
        // Where members download the app (https only), and the versionCode of that file. Empty = no install steps and no "newer version".
        'download_url' => env('ANDROID_DOWNLOAD_URL'),
        'version' => env('ANDROID_VERSION', 0),
        // The versionName of that file (like "0.3"), shown to members on Settings > The COG Audio app. Empty = no version line.
        'version_name' => env('ANDROID_VERSION_NAME'),
    ],

    // The COG Audio iPhone app (App\Support\IphoneApp). Its web view's user agent contains "COGAudioApp-iOS/"; it catches cogaudio:// links.
    'iphone' => [
        'scheme' => 'cogaudio',
        // https address of the Ad Hoc manifest (.plist) and the version of that build. Empty = no iPhone install button and no "newer version".
        'manifest_url' => env('IOS_MANIFEST_URL'),
        'version' => env('IOS_VERSION', 0),
    ],

    // Proxies to trust (X-Forwarded-*): '*' or comma-separated IPs. Empty = trust none. Applied in AppServiceProvider.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Demo/fake data (known-password accounts) is seeded only in local/testing, or when this is true.
    // Never set it on a real production server.
    'seed_demo' => (bool) env('SEED_DEMO', false),

];
