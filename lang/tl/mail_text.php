<?php

// Tagalog email text for member notifications. English source: lang/en/mail_text.php.
// Lines marked "TODO owner check" are listed in brain/Decisions/tagalog-strings.md.

return [
    'hello' => 'Hello :name,',
    'duty' => 'Duty',
    'event' => 'Event',
    'when' => 'Kailan',
    'where' => 'Saan',
    'status' => 'Status',
    'open_dashboard' => 'Buksan ang dashboard ko',
    'date_tbc' => 'petsang kukumpirmahin pa',

    'button_fallback' => 'Hindi gumagana ang button? Ilipat ang email na ito mula Spam papunta sa inbox mo, o i-type ang :site sa browser mo at mag-log in.', // TODO owner check
    'button_fallback_secret' => 'Hindi gumagana ang button? Ilipat ang email na ito mula Spam papunta sa inbox mo, o kopyahin ang link na ito sa browser mo:', // TODO owner check

    // The label in the dark band of every email: "CH 01 — Duty" (App\Enums\MailChannel).
    'channel' => [
        'duty' => 'Duty',
        'announcement' => 'Anunsyo',
        'account' => 'Account',
        'applications' => 'Applications',
        'gear' => 'Gamit',
        'team' => 'Team',
    ],

    'assigned' => [
        'subject' => 'Bagong duty: :role',
        'intro' => 'Binigyan ka ng duty. Salamat sa pagse-serve.',
        'outro' => 'Pakibuksan ang dashboard mo para tanggapin o tanggihan ito.',
    ],

    'assigned_many' => [
        'subject' => 'May :count duty ka|May :count duty ka', // TODO owner check
        'intro' => 'Ito ang mga bago mong duty. Salamat sa pagse-serve.', // TODO owner check
        'outro' => 'Pakibuksan ang dashboard mo para tanggapin o tanggihan ang bawat isa.', // TODO owner check
    ],

    'serving' => [
        'subject' => 'Magse-serve ka: :role', // TODO owner check
        'message' => 'Magse-serve ka bilang :role sa :event, :when. Hindi ka puwede? Buksan ang dashboard mo.', // TODO owner check
        'intro' => 'Magse-serve ka sa petsang ito. Tanggap na ito. Salamat sa pagse-serve.', // TODO owner check
        'outro' => 'Hindi ka puwede? Buksan ang dashboard mo at i-tap ang “Hindi ako puwede”.', // TODO owner check
    ],

    'serving_many' => [
        'subject' => '{1} Magse-serve ka sa petsang ito|[2,*] Magse-serve ka sa mga petsang ito', // TODO owner check
        'message' => '{1} Magse-serve ka sa petsang ito. Hindi ka puwede? Buksan ang dashboard mo.|[2,*] Magse-serve ka sa mga petsang ito. May petsang hindi ka puwede? Buksan ang dashboard mo.', // TODO owner check
        'intro' => 'Tanggap na ang mga duty na ito. Salamat sa pagse-serve.', // TODO owner check
        'outro' => 'May petsang hindi ka puwede? Buksan ang dashboard mo at i-tap ang “Hindi ako puwede” sa petsang iyon.', // TODO owner check
    ],

    'reminder' => [
        'subject' => 'Paalala: :role :phrase',
        'title' => 'Magse-serve ka :phrase',
        'intro' => 'Salamat sa pagse-serve.',
        'tomorrow' => 'bukas',
        'today' => 'ngayon',
        'message' => 'Paalala: magse-serve ka :phrase bilang :role sa :event, :when, :place.', // TODO owner check
        'date_tbc' => 'petsa na kukumpirmahin', // TODO owner check
        'soon' => 'sa loob ng mga :count oras|sa loob ng mga :count oras',
    ],

    'swap' => [
        'requested_subject' => 'Kaya mo bang mag-cover? :role',
        'requested' => 'Hindi makakapag-serve si :offerer:why at hiniling niyang i-cover mo ang :what. Buksan ang dashboard mo para pumayag.',
        'requested_status' => 'Hinihintay ang sagot mo',
        'claimed_subject' => 'May nag-alok mag-cover: :role',
        'claimed' => 'Nag-alok si :claimer na i-cover ang :what mo. Hinihintay ang approval ng admin.',
        'waiting_admin' => 'Hinihintay ang approval ng admin',
        'admin_claimed_subject' => 'Kailangan ng approval ang cover: :role',
        'admin_claimed' => 'Nag-alok si :claimer na i-cover ang :what ni :offerer. Pakiapprove o pakitanggihan.',
        'open_swaps' => 'Buksan ang mga swap',
        'approved_subject' => 'Na-approve ang cover: :role',
        'approved_offerer' => 'Na-approve ang request mong magpa-cover. Si :claimer na ang magko-cover sa :what. Wala ka na sa duty na ito.',
        'approved_claimer' => 'Na-approve ang alok mong mag-cover. Ikaw na ang may :what.',
        'approved_status' => 'Na-approve',
        'rejected_subject' => 'Hindi na-approve ang cover: :role',
        'rejected_offerer' => 'Hindi na-approve ang request mong magpa-cover. Ikaw pa rin ang naka-duty sa :what.',
        'rejected_other' => 'Hindi na-approve ang cover para sa :what. Si :offerer pa rin ang naka-duty.',
        'rejected_status' => 'Hindi na-approve',
        'what' => ':role sa :event, :when', // TODO owner check
    ],

    'declined' => [
        'subject' => 'Hindi makakapunta: :role',
        'someone' => 'Isang miyembro',
        'reason' => ' Dahilan: :reason.',
        'message' => 'Hindi makakapunta si :who (:role, :event, :when).:why Pakihanap ng kapalit.', // TODO owner check
        'action' => 'Buksan ang week board',
    ],

    'accepted' => [
        'subject' => 'Tinanggap: :who, :role', // TODO owner check
        'message' => 'Tinanggap ni :who ang :role para sa :event.', // TODO owner check
        'action' => 'Buksan ang week board',
    ],

    'gear' => [
        'subject' => 'Pakibalik ang :item',
        'message' => 'Pakibalik ang :item sa audio team. Salamat!',
        'action' => 'Tingnan ang dashboard ko',
    ],

    'announcement' => [
        'subject' => 'Anunsyo: :title',
        'private_subject' => 'Mensahe para sa iyo: :title', // TODO owner check
    ],
];
