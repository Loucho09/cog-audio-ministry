<?php

// Tagalog copy for the account settings page. English source: lang/en/settings.php.
// Lines marked "TODO owner check" are listed in brain/Decisions/tagalog-strings.md.

return [
    'title' => 'Settings',
    'lead' => 'Piliin kung paano lalabas ang app at paano ka namin kakausapin. Ikaw lang ang makakapagpalit nito.',
    'link' => 'Settings',

    'language' => [
        'heading' => 'Wika',
        'hint' => 'Gagamitin sa app at sa mga email na ipapadala namin sa iyo.',
        'en' => 'English',
        'tl' => 'Tagalog',
    ],

    'appearance' => [
        'heading' => 'Itsura',
        'hint' => 'Susundan ka nito sa bawat phone at computer na gamit mo.',
        'system' => 'Kapareho ng device ko',
        'light' => 'Maliwanag',
        'dark' => 'Madilim',
    ],

    'emails' => [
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
        'heading' => 'Pangalan, email at password',
        'hint' => 'Palitan ang mga ito sa profile page mo.',
        'link' => 'Buksan ang profile',
    ],

    'save' => 'I-save ang settings',
    'saving' => 'Sine-save…',
    'saved' => 'Na-save ang settings.',
    'theme_saved' => 'Na-save ang itsura sa account mo.',

    // Settings > The COG Audio app. English source: lang/en/settings.php.
    'app' => [
        'card_heading' => 'Ang COG Audio app',
        'card_hint' => 'Kunin ang app sa phone mo, o i-update ito sa pinakabagong version.', // TODO owner check
        'card_link' => 'Kunin o i-update ang app', // TODO owner check
        'title' => 'Ang COG Audio app',
        'lead' => 'Ang mga duty, schedule at duty alarm mo sa phone mo. Laging nandito ang pinakabagong version.', // TODO owner check
        'back' => 'Bumalik sa settings', // TODO owner check
        'newest' => 'Pinakabagong version: :version', // TODO owner check
        'android' => [
            'heading' => 'Android',
            'button' => 'I-download ang pinakabagong app', // TODO owner check
            'steps' => [
                'download' => 'I-tap ang "I-download ang pinakabagong app", tapos buksan ang file.', // TODO owner check
                'allow' => 'Kung magtanong ang phone mo, payagan ang browser mo na mag-install ng apps.', // TODO owner check
                'open' => 'Buksan ang COG Audio. Kung nasa iyo na ito dati, naka-sign in ka pa rin at naka-on pa rin ang alarm mo.', // TODO owner check
            ],
            'soon' => 'Hindi pa puwedeng i-download ang Android app. Pakitingnan ulit ang page na ito mamaya.', // TODO owner check
        ],
        'iphone' => [
            'heading' => 'iPhone',
            'button' => 'I-install ang pinakabagong app', // TODO owner check
            'registered' => 'Ang mga iPhone lang na naka-register sa ministry ang makakapag-install ng app. Hilingin muna sa branch admin mo na i-register ang iPhone mo.', // TODO owner check
            'steps' => [
                'safari' => 'Buksan ang page na ito sa Safari.', // TODO owner check
                'install' => 'I-tap ang "I-install ang pinakabagong app", tapos i-tap ang Install.', // TODO owner check
                'open' => 'Buksan ang COG Audio mula sa home screen mo.', // TODO owner check
            ],
            'home_screen' => [
                'safari' => 'Buksan ang page na ito sa Safari.', // TODO owner check
                'share' => 'I-tap ang Share button, tapos ang "Add to Home Screen".', // TODO owner check
                'open' => 'Buksan ang COG Audio mula sa home screen mo at mag-sign in.', // TODO owner check
                'messages' => 'Sa Settings, i-tap ang "I-on" sa "Ang phone na ito" at payagan ang mga mensahe, para sa mga paalala ng duty (iOS 16.4 o mas bago).', // TODO owner check
                'arrival' => 'I-on ang Church arrival alerts at i-tap ang "Payagan ang location" para mabati ka kapag binuksan mo ang app sa church.', // TODO owner check
            ],
        ],
        'updates' => [
            'heading' => 'Para laging updated', // TODO owner check
            'app' => 'Kapag may mas bagong version, sasabihin ito ng app. Bumalik sa page na ito at i-download ulit.', // TODO owner check
            'install_over' => 'Mai-install ang bagong version sa ibabaw ng luma, kaya hindi mo na kailangang burahin ang luma.', // TODO owner check
        ],
    ],
];
