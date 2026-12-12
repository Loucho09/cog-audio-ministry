<?php

// Tagalog copy for the duty alarm pages. English source: lang/en/alarm.php.

return [
    'connect' => [
        'title' => 'Ikonekta ang phone na ito?', // TODO owner check
        'text' => 'Makikita ng COG Audio app ang mga susunod mong duty, para tumunog ito bago magsimula ang mga iyon.', // TODO owner check
        'who' => 'Naka-sign in ka bilang :name', // TODO owner check
        'button' => 'Ikonekta ang phone na ito', // TODO owner check
        'busy' => 'Kumokonekta…', // TODO owner check
    ],

    'open' => [
        'title' => 'Isang hakbang na lang', // TODO owner check
        'text' => 'I-tap ang button para bumalik sa app at matapos ito.', // TODO owner check
        'button' => 'Buksan ang COG Audio', // TODO owner check
        'help' => 'Gagana ang button nang :minutes minuto. Kung walang mangyari, magsimula ulit sa app.', // TODO owner check
    ],

    'from_app' => [
        'title' => 'Buksan ito mula sa app', // TODO owner check
        'text' => 'Para magkonekta ng phone, buksan ang COG Audio app sa phone na iyon at i-on ang duty alarm.', // TODO owner check
    ],

    'home' => 'Pumunta sa home', // TODO owner check

    'settings' => [
        'heading' => 'Duty alarm', // TODO owner check
        'about' => 'Tumutunog bago ang bawat duty na tinanggap mo, kahit naka-silent ang phone na ito.', // TODO owner check
        'this_phone' => 'Ang phone na ito', // TODO owner check
        'on' => 'Naka-on sa phone na ito', // TODO owner check
        'in_app' => 'Sa app, puwede mong piliin kung gaano kaaga ito tutunog, subukan ito, o i-off ito.', // TODO owner check
        'open' => 'Buksan ang alarm', // TODO owner check
        'newest' => 'I-download ang pinakabagong app', // TODO owner check
        'newest_hint' => 'Sasabihin ng app kapag may mas bagong version. I-download ito at buksan ang file. Mananatiling naka-on ang alarm mo.', // TODO owner check
        'needs_app' => 'Kailangan nito ang COG Audio app sa phone na ito.', // TODO owner check
        'steps' => [
            'download' => 'I-tap ang "I-download ang app", tapos buksan ang file.', // TODO owner check
            'allow' => 'Kung magtanong ang phone mo, payagan ang browser mo na mag-install ng apps.', // TODO owner check
            'sign_in' => 'Buksan ang COG Audio at mag-sign in.', // TODO owner check
            'turn_on' => 'Bumalik dito, i-tap ang "Nasa akin na ang app" at i-on ang alarm. Puwede ring pindutin nang matagal ang icon ng app at i-tap ang "Duty alarm".', // TODO owner check
        ],
        'download' => 'I-download ang app', // TODO owner check
        'have_it' => 'Nasa akin na ang app', // TODO owner check
        'missing' => 'Wala pa ang app sa phone na ito. Sundin muna ang mga hakbang dito.', // TODO owner check
        'missing_connected' => 'Wala na ang app sa phone na ito, kaya hindi makakatunog ang alarm dito.', // TODO owner check
        'iphone' => [
            'registered' => 'Ang mga iPhone lang na naka-register sa ministry ang makakapag-install ng app. Hilingin muna sa branch admin mo na i-register ang iPhone mo.', // TODO owner check
            'steps' => [
                'safari' => 'Buksan ang page na ito sa Safari.', // TODO owner check
                'install' => 'I-tap ang "I-download ang app", tapos i-tap ang Install.', // TODO owner check
                'sign_in' => 'Buksan ang COG Audio mula sa home screen mo at mag-sign in.', // TODO owner check
                'turn_on' => 'Sa app, pumunta sa Settings at i-tap ang "Buksan ang alarm" para i-on ito.', // TODO owner check
            ],
            'newest_hint' => 'Sasabihin ng app kapag may mas bagong version. I-tap ang button at i-install ito. Mananatiling naka-on ang alarm mo.', // TODO owner check
        ],
    ],

    'refused' => 'Hindi ito gumana. Kumonekta ulit mula sa app.', // TODO owner check
];
