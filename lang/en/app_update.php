<?php

// App version control: the update prompts inside the apps (x-app-version-check) and Admin > App versions.
return [
    'optional_title' => 'New version available',
    'optional_body' => 'A new version of the COG Audio app is ready.',
    'force_title' => 'Update needed',
    'force_body' => 'A new version of the COG Audio app is ready. Install it to keep using the app.',
    'alarm' => 'Your duty alarm still rings while you update.',
    'update_now' => 'Update now',
    'later' => 'Later',
    'download' => 'Download the new version',

    'admin' => [
        'lead' => 'Phones follow these rules the next time the app opens or comes back. No new app release is needed.',
        'latest' => 'Latest version code',
        'latest_help' => 'The version code of the newest app you uploaded. 0 = no app to download.',
        'name' => 'Latest version name',
        'minimum' => 'Minimum required version code',
        'minimum_help' => 'Phones below this see "Update needed" and cannot open the app. 0 = nobody has to update.',
        'link' => 'Download link',
        'android_link_help' => 'The https address of the .apk file.',
        'ios_link_help' => 'The https address of the install manifest (.plist).',
        'message' => 'Update message',
        'message_help' => 'Shown to members in the update prompt. Up to 240 characters.',
        'force' => 'Require the latest version',
        'force_help' => 'On: every phone below the latest version sees "Update needed".',
        'save' => 'Save',
        'saved' => 'App versions saved',
    ],
];
