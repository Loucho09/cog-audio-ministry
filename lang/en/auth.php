<?php

// Login, password and first-login wording (Simple UX phase 7).
// 'failed' is shown for a wrong email or password. It says the same thing for both, so it never reveals if an account exists.

return [
    'failed' => "That email or password isn't right. Please check and try again.",
    'password' => "That password isn't right. Please try again.",
    'throttle' => 'Too many tries. Please wait :seconds seconds, then try again.',

    // Why we ask people to choose their own password (first login and set-password screens).
    'why_own_password' => 'Choose your own password so only you can log in.',
    'why_own_password_forced' => 'For your safety, please set your own password before you start.',
    'rules' => 'At least :min characters, with letters and numbers.',
    'rules_example' => 'Example: Marilag2026sound',

    // Homepage header "Log in" button, PC and phone (components/immersive/layout.blade.php).
    'log_in' => 'Log in',

    // Login page (immersive design, resources/views/auth/login.blade.php).
    'login' => [
        'members_area' => 'Members area',
        'heading' => 'Welcome back',
        'lead' => 'Log in to see your duties, schedule, and announcements.',
        'not_member' => 'Not a member yet?',
        'apply' => 'Apply to join the team',
        'get_app' => 'Get the app',
        'home' => 'Home',
        'time_left' => 'Time left:',
        'caps_lock' => 'Caps Lock is on.',
        'back' => 'Back to log in',
        'signed_in' => 'Signed in',
    ],

    // Racket string password card (login and the first-password step; resources/js/immersive/racket-field.js).
    'racket' => [
        'login_title' => 'Log in to :name',
        'welcome' => 'Welcome back',
        'password_saved' => 'Password saved',
        'hint_empty' => ':min+ characters, like 3 words',
        'hint_weak' => 'Weak. Add :n more words.',
        'hint_weak_one' => 'Weak. Add 1 more word.',
        'hint_common' => 'Common pattern. Length beats symbols.',
        'hint_strong' => 'Strong. Long beats clever.',
        'thrown_short' => 'Thrown out: too short. Try 3 or 4 words.',
        'thrown_common' => 'Thrown out: too common. Try 3 or 4 words.',
    ],

    // Inside the app, when a link from outside opened the homepage (partials/app-link-choice).
    'app_choice' => [
        'heading' => 'Where would you like to go?',
        'lead' => 'You opened a link to the COG Audio Ministry website in the app.',
        'login' => 'Log in',
        'site' => 'See the website',
        'always' => 'Always do this on this phone',
        'reset' => 'Ask me again when a link opens the app',
        'reset_done' => "Done. We'll ask next time.",
    ],

    // Strength curve on the set / reset password page (the site's rules: length, a letter, a number).
    'strength' => [
        'weak' => 'Weak',
        'medium' => 'Almost there',
        'strong' => 'Good',
    ],

    // Forgot password page (immersive design, resources/views/auth/forgot-password.blade.php).
    'forgot' => [
        'heading' => 'Forgot your password?',
        'lead' => "Type the email on your account and we'll send you a link to choose a new one.",
        'sent_heading' => 'Check your email',
        'send' => 'Send reset link',
        'send_again' => 'Send again',
        'sending' => 'Sending…',
    ],

    // Reset / set password page (immersive design, resources/views/auth/reset-password.blade.php).
    'reset' => [
        'heading' => 'Choose a new password',
        'lead' => 'Enter a new password for your account.',
        'email_note' => 'This email comes from your link.',
        'save' => 'Save new password',
        'saving' => 'Saving…',
    ],

    // Friendly password errors (used by the change-password and set-password forms).
    'messages' => [
        'password_required' => 'Please type a new password.',
        'password_min' => 'Make your password at least :min characters long.',
        'password_letters' => 'Add at least one letter to your password.',
        'password_numbers' => 'Add at least one number to your password.',
        'password_confirmed' => "The two passwords don't match yet. Please type the same one again.",
        'password_different' => 'Your new password must be different from the temporary one.',
        'current_wrong' => "That temporary password isn't right. Please check and try again.",
        'current_required_own' => 'Please type your current password.',
        'current_wrong_own' => "That isn't your current password. Please check and try again.",
        'current_required' => 'Please type the temporary password from your admin.',
    ],
];
