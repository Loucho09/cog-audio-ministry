<?php

// Join form wording (Simple UX phase 7). Used by App\Http\Requests\StoreJoinApplicationRequest.
// The duplicate message is the same neutral text for "already a member" and "already applied",
// so it never reveals whether an account exists.

return [
    'duplicate' => "We can't take a new request with this email. If you already asked to join or have an account, please wait for our reply or try logging in.",
    'success' => "Thank you! We'll message you within the week.",
    'thanks_name' => 'Thank you, :name!',

    'messages' => [
        'full_name' => 'Please add your first and last name.',
        'full_name_max' => 'Please use a shorter name (:max letters or less).',
        'contact_number' => 'Use a PH mobile number like 917 123 4567.',
        'email_required' => 'Please add your email so we can reach you.',
        'email_invalid' => 'That email looks incomplete.',
        'email_max' => 'Please use a shorter email.',
        'age' => 'Please type your age in numbers, like 24.',
        'facebook_required' => 'Please add your Facebook profile link so the team knows who you are.',
        'facebook_url' => 'Paste the link of your Facebook profile, like facebook.com/yourname.',
        'consent' => 'Please tick the box so we can contact you about your request.',
        'roles' => 'Please choose where you would like to serve.',
        'experience' => 'Please tell us your experience level.',
        'branch_required' => 'Please choose your church.',
        'branch_exists' => 'Please choose your church from the list.',
        'availability' => 'Please pick at least one time you are free.',
        'visit_service' => 'Please pick one of the listed services to visit, or choose "No, I\'m ready to join".',
        'note_max' => 'Please keep your note under :max characters.',
    ],

    'attributes' => [
        'full_name' => 'full name',
        'contact_number' => 'mobile number',
        'email' => 'email',
        'branch_id' => 'church',
        'roles' => 'where to serve',
        'experience' => 'experience',
        'message' => 'note',
        'facebook_url' => 'Facebook link',
        'consent' => 'permission to contact you',
    ],

    // Closing the form with answers filled in (components/join/form + scope, resources/js/join-form.js).
    'leave' => [
        'title' => 'Leave for now?',
        'body' => 'Your answers stay saved on this device for 7 days.',
        'leave' => 'Leave',
        'keep_going' => 'Keep going',
    ],

    'draft' => [
        'saved' => 'Draft saved',
        'saved_line' => 'Step :step of 3 · kept 7 days',
        'continue' => 'Continue',
        'welcome_back' => 'Welcome back. We kept your answers.',
        'start_over' => 'Start over',
    ],
    // The phone app's top bar on /join and /join/thanks (components/public-layout appShell).
    'app' => [
        'back' => 'Back to sign in',
    ],

    // Link preview when /join or an invite link is shared (App\Support\JoinSharePreview).
    'share' => [
        'title' => 'Join the :name',
        'description' => 'No experience needed. Serve with the sound, stage and livestream team. Tap to apply.',
        'image_alt' => 'A sound console with the COG Audio logo and the words: Join the audio team. No experience needed.',
    ],
];
