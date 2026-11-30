<?php

// Copy and icons for the five ways to serve: the step 1 cards and the section's role chips (owner brief, Apply flow v2).
// Keys must match App\Enums\JoinRole values (the server rejects anything else). Icons: components/tabler-icon.blade.php.
return [
    'sound' => ['title' => 'Sound / FOH & monitors', 'line' => 'Mix the service the church hears', 'icon' => 'adjustments-horizontal'],
    'livestream' => ['title' => 'Livestream', 'line' => 'Run cameras and the online stream', 'icon' => 'broadcast'],
    'stage' => ['title' => 'Stage / patching', 'line' => 'Set up mics, cables and stands', 'icon' => 'plug-connected'],
    'recording' => ['title' => 'Recording', 'line' => 'Capture worship and messages', 'icon' => 'microphone'],
    'not_sure' => ['title' => 'Not sure yet', 'line' => 'We will help you find your fit', 'icon' => 'users'],
];
