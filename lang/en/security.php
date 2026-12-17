<?php

// Account security: "Secure your account" steps, recovery email, security emails
// (brain/Features/recovery-email.md). English only here.

return [
    'setup' => [
        'title' => 'Secure your account',
        'step_of' => 'Step :n of 3',
        'steps' => [
            'password' => 'Password',
            'recovery' => 'Recovery email',
            'done' => 'Done',
        ],
        'log_out' => 'Log out',
        'logging_out' => 'Logging out…',
        'sending' => 'Sending…',
        'saving' => 'Saving…',
    ],

    'password' => [
        'heading' => 'Choose your own password',
        'intro' => 'You signed in with a temporary password. Choose a new one that only you know.',
        'current' => 'Temporary password from your admin',
        'new' => 'New password',
        'confirm' => 'Confirm new password',
        'rules' => 'At least :min characters, with a capital letter, a small letter and a number. Common or leaked passwords are not accepted.',
        'save' => 'Save my password',
        'saved' => 'Your password has been changed.',
        'uncompromised' => 'This password has appeared in a data leak. Please choose a different one.',
        'mixed' => 'Use at least one capital letter and one small letter.',
    ],

    'recovery' => [
        'heading' => 'Add a recovery email',
        'intro' => 'Add a second email so you can always get back in. If you forget your password, the reset link goes there too.',
        'admin_note' => 'Admins need a confirmed recovery email before opening the admin panel.',
        'label' => 'Recovery email',
        'hint' => 'Use a personal email that is different from the one you sign in with.',
        'send' => 'Send confirm link',
        'skip' => 'Skip for now',
        'skipped' => 'Skipped for now. You can add a recovery email anytime in Settings.',
        'inbox_heading' => 'Check your inbox',
        'inbox_intro' => 'We sent a confirm link to :email. Open it within :minutes minutes.',
        'inbox_spam' => 'Not there? Check your spam folder, or send it again. Still nothing after a few minutes? The address may already be used by another account, so try a different one.',
        'resend' => 'Send the link again',
        'resend_wait' => 'You can send it again in :seconds seconds.',
        'resent' => 'Sent. Check your inbox.',
        'throttled' => 'Too many emails for now. Please try again in :minutes minutes.',
        'different' => 'Use a different email',
        'current_password' => 'Your current password',
        'current_password_hint' => 'To keep your account safe, enter your password to add this email.',
        'nothing_pending' => 'There is no email waiting to be confirmed.',
    ],

    'verify' => [
        'ok_title' => 'Recovery email confirmed',
        'ok_body' => 'From now on, password reset links also go to :email.',
        'continue' => 'Continue',
        'sign_in' => 'Sign in',
        'bad_title' => 'This link no longer works',
        'bad_body' => 'It may have expired or been used already. Sign in and send a new link from Settings.',
    ],

    'validation' => [
        'required' => 'Enter a recovery email.',
        'email' => 'Enter a valid email address, like name@gmail.com.',
        'max' => 'This email is too long.',
        'same_as_main' => 'Use a different email from the one you sign in with.',
        'taken' => 'This email is already used by another account. Please use a different one.',
        'same_as_current' => 'This is already your recovery email.',
    ],

    'settings' => [
        'heading' => 'Security',
        'intro' => 'A recovery email lets you get back in if you lose access to your main email.',
        'recovery_label' => 'Recovery email',
        'none' => 'Not added yet',
        'verified' => 'Verified',
        'not_verified' => 'Not verified',
        'pending' => 'Waiting for confirmation of :email',
        'add' => 'Add a recovery email',
        'change' => 'Change recovery email',
        'new_label' => 'New recovery email',
        'current_password' => 'Your current password',
        'current_password_hint' => 'To keep your account safe, enter your password to make this change.',
        'send' => 'Send confirm link',
        'sent' => 'We sent a confirm link to :email. Your current recovery email keeps working until you confirm the new one.',
        'old_stays' => 'Your current recovery email keeps working until the new one is confirmed.',
    ],

    'dashboard' => [
        'reminder_label' => 'Account safety',
        'reminder' => 'Add a recovery email so you can get back in if you forget your password.',
        'add_now' => 'Add now',
    ],

    'admin' => [
        'column' => 'Recovery email',
        'verified' => 'Verified',
        'missing' => 'Missing',
        'filter_missing' => 'Missing recovery email',
        'clear' => 'Clear recovery email',
        'clear_heading' => 'Clear this recovery email?',
        'clear_body' => 'Password reset links will go to the sign-in email only. The member is asked to add a new recovery email at their next sign-in.',
        'clear_confirm' => 'Yes, clear it',
        'cleared' => 'Recovery email cleared.',
    ],

    'email_change' => [
        'pending' => 'Waiting for you to confirm :email. Until then, you still sign in with your current email.',
        'cancel' => 'Cancel this change',
        'sent' => 'We sent a confirm link to :email. Your sign-in email stays the same until you open it. Nothing after a few minutes? Check your spam folder. The address may also be used by another account, so try a different one.',
        'cancelled' => 'Email change cancelled. Your sign-in email is unchanged.',
        'changed' => 'Your sign-in email is now :email.',
        'taken' => 'This email is already used by an account. Please use another one.',
        'own_recovery' => 'This is your recovery email. Please use a different address to sign in.',
        'throttled' => 'Too many emails. Please try again in :minutes minutes.',
        'ok_title' => 'Sign-in email changed',
        'ok_body' => 'From now on, you sign in with :email.',
        'bad_title' => 'This link no longer works',
        'bad_body' => 'It may have expired or been used already. You can ask for a new link on your Profile page.',
        'continue' => 'Go to my profile',
    ],

    'mail' => [
        'hello' => 'Hello :name,',
        'email_confirm' => [
            'subject' => 'Confirm your new sign-in email',
            'intro' => 'You asked to use this email to sign in to your COG Audio Ministry account.',
            'action' => 'Confirm this email',
            'ignore' => 'If you did not ask for this, you can ignore this email. Nothing will change.',
        ],
        'email_requested' => [
            'subject' => 'Someone asked to change your sign-in email',
            'intro' => 'A change of the sign-in email on your COG Audio Ministry account to :email was asked for. It only happens once that address confirms it. Until then you keep signing in with this email.',
            'not_you' => 'If you did not ask for this, please change your password and contact your branch admin right away.',
        ],
        'email_changed' => [
            'subject' => 'Your sign-in email was changed',
            'intro' => 'The sign-in email on your COG Audio Ministry account is now :email. This address no longer signs in.',
            'not_you' => 'If you did not make this change, please contact your branch admin right away.',
        ],
        'verify' => [
            'subject' => 'Confirm your recovery email',
            'intro' => 'You asked to use this email as the recovery email for your COG Audio Ministry account.',
            'action' => 'Confirm this email',
            'expires' => 'This link works for :minutes minutes and only once.',
            'ignore' => 'If you did not ask for this, you can ignore this email. Nothing will change.',
        ],
        'added' => [
            'subject' => 'A recovery email was added',
            'intro' => 'A recovery email was added to your COG Audio Ministry account: :email. Password reset links now go there too.',
            'not_you' => 'If you did not do this, please contact your branch admin right away.',
        ],
        'removed' => [
            'subject' => 'Your recovery email was removed',
            'intro' => 'An admin removed the recovery email from your COG Audio Ministry account. Password reset links now go only to your sign-in email.',
            'not_you' => 'You will be asked to add a new recovery email the next time you sign in. If this is a surprise, please contact your branch admin.',
        ],
        'changed' => [
            'subject' => 'Your recovery email was changed',
            'intro' => 'The recovery email on your COG Audio Ministry account is now :email.',
            'not_you' => 'If you did not make this change, please contact your branch admin right away.',
        ],
    ],
];
