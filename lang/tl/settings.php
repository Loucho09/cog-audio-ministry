<?php

// Tagalog copy for the account settings page. English source: lang/en/settings.php.
// Lines marked "TODO owner check" are listed in brain/Decisions/tagalog-strings.md.

return [
    'title' => 'Settings',
    'lead' => 'Piliin kung paano lalabas ang app at paano ka namin kakausapin. Ikaw lang ang makakapagpalit nito.',
    'link' => 'Settings',

    'language' => [
        'label' => 'CH 01 — WIKA',
        'heading' => 'Wika',
        'hint' => 'Gagamitin sa app at sa mga email na ipapadala namin sa iyo.',
        'en' => 'English',
        'tl' => 'Tagalog',
    ],

    'appearance' => [
        'label' => 'CH 02 — ITSURA',
        'heading' => 'Itsura',
        'hint' => 'Susundan ka nito sa bawat phone at computer na gamit mo.',
        'system' => 'Kapareho ng device ko',
        'light' => 'Maliwanag',
        'dark' => 'Madilim',
    ],

    'emails' => [
        'label' => 'CH 03 — EMAIL',
        'heading' => 'Mga email',
        'hint' => 'Lagi mong makikita ang mga update sa app (ang bell). Lagi ring ipapadala ang mga email tungkol sa password at account mo.',
        'duty' => 'Bagong duty at mga sagot',
        'duty_hint' => 'Kapag binigyan ka ng duty, o may sumagot sa isang duty.',
        'swaps' => 'Mga pakiusap na mag-cover',
        'swaps_hint' => 'Kapag may nagpapa-cover, may nag-alok mag-cover, o na-approve ang cover.', // TODO owner check
        'reminders' => 'Mga paalala',
        'reminders_hint' => 'Isang araw bago at :hours oras bago ang duty mo, at mga gamit na kailangang ibalik.',
        'announcements' => 'Mga anunsyo',
        'announcements_hint' => 'Kapag may balita ang admin mo at gusto niyang i-email ito.',
        'all_off' => 'Naka-off ang lahat ng email sa account mo ngayon. Buksan ulit ito sa profile mo.',
        'all_off_link' => 'Buksan ang profile',
    ],

    'account' => [
        'label' => 'CH 04 — ACCOUNT',
        'heading' => 'Pangalan, email at password',
        'hint' => 'Palitan ang mga ito sa profile page mo.',
        'link' => 'Buksan ang profile',
    ],

    'save' => 'I-save ang settings',
    'saving' => 'Sine-save…',
    'saved' => 'Na-save ang settings.',
    'theme_saved' => 'Na-save ang itsura sa account mo.',
];
