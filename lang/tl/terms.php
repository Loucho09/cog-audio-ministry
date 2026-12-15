<?php

// Tagalog for the member area. English source: lang/en/terms.php.
// Only member-facing groups are here; admin-only groups (board, admin_home, inbox, overview, admin_form,
// join, announcement) fall back to English (config app.fallback_locale).
// Lines marked "TODO owner check" are listed in brain/Decisions/tagalog-strings.md.

return [

    'tone' => [
        'done' => 'Tapos na',
        'needs_you' => 'Kailangan ka',
        'waiting' => 'Naghihintay',
        'info' => 'Paalala',
    ],

    'step' => [
        'done' => 'tapos na',
        'current' => 'kasalukuyang hakbang',
        'next' => 'susunod',
        'label' => 'Progreso',
    ],

    'things' => [
        'duty' => 'Duty',
        'spot' => 'Puwesto',
        'empty_spot' => 'Bakanteng puwesto',
        'cover' => 'Cover',
        'ask_cover' => 'Magpa-cover sa iba',
        'needs_cover' => 'Mga duty na kailangan ng cover',
        'i_can_cover' => 'Kaya kong mag-cover',
        'service' => 'Service',
        'create_services' => 'Gawin ang mga service ngayong buwan',
        'cant_serve' => 'Mga araw na hindi ako makakapag-serve',
        'add_cant_serve' => 'Magdagdag ng araw na hindi ako makakapag-serve',
        'borrow' => 'Hiramin',
        'bring_back' => 'Ibalik',
        'bring_back_by' => 'Ibalik bago ang',
        'how_is_it' => 'Kumusta ang gamit?',
        'gear_stickers' => 'Mga sticker ng gamit',
        'scan_gear' => 'I-scan ang gamit',
        'join_request' => 'Request na sumali',
        'people_join' => 'Mga gustong sumali',
        'training' => 'Training',
        'skill' => 'Skill',
        'trained_by' => 'Nag-train',
        'announcement' => 'Anunsyo',
    ],

    'duty' => [
        'assigned' => 'Pakisagot',
        'accepted' => 'Magse-serve ka',
        'declined' => 'Hindi makakapunta',
        'swap_requested' => 'Naghahanap ng cover',
        'swapped' => 'May cover na',
    ],

    'swap' => [
        'open' => 'Naghahanap ng cover',
        'claimed' => 'Hinihintay ang OK ng admin',
        'approved' => 'May cover na',
        'rejected' => 'Hindi na-approve',
        'cancelled' => 'Kinansela',
    ],

    'equipment' => [
        'available' => 'Puwedeng hiramin',
        'borrowed' => 'Hiniram',
        'maintenance' => 'Inaayos',
        'retired' => 'Hindi na ginagamit',
    ],

    'return_condition' => [
        'ok' => 'Maayos',
        'missing_parts' => 'May kulang na parte',
        'damaged' => 'Sira',
    ],

    'training_level' => [
        'learning' => 'Nag-aaral pa',
        'assisted' => 'Kaya kung may tulong',
        'solo' => 'Kaya nang mag-isa',
    ],

    'duty_card' => [
        'next' => 'Ang susunod mong duty',
        'in_days' => 'sa loob ng :count araw|sa loob ng :count araw',
        'today' => 'ngayon',
        'tomorrow' => 'bukas',
        'arrive' => 'dumating nang :time',
        'yes' => 'Oo, magse-serve ako',
        'cant' => 'Hindi ako puwede',
        'sorry' => 'Pasensya na at hindi ka makakapunta. Bakit? (hindi required)',
        'told' => 'Sasabihan agad ang admin mo para makahanap siya ng kapalit.',
        'ask_cover' => 'Magpa-cover sa iba',
        'just_decline' => 'Tumanggi na lang',
        'back' => 'Bumalik',
        'reason' => [
            'work' => 'Trabaho',
            'sick' => 'May sakit',
            'travel' => 'May biyahe',
            'family' => 'Pamilya',
            'other' => 'Iba pa',
        ],
        'declined_done' => 'Salamat sa pagsabi. Nasabihan na ang admin mo.',
        'cover_title' => 'Sino ang puwedeng mag-cover sa :when, :role?',
        'cover_everyone' => 'Tanungin lahat sa branch ko',
        'cover_one' => 'Tanungin ang isang tao',
        'cover_pick' => 'Pumili ng kasama',
        'cover_send' => 'Ipadala ang request',
        'cover_sent' => 'Naipadala ang request na mag-cover. Ikaw pa rin ang naka-duty hangga\'t hindi pa nag-a-approve ang admin mo.',
        'your_cover' => 'Ang request mong mag-cover',
        'step_asked' => 'Nagtanong',
        'step_said_yes' => 'Pumayag si :name',
        'step_someone' => 'May pumayag',
        'step_admin' => 'OK ng admin',
        'still_on_duty' => 'Ikaw pa rin ang naka-duty hangga\'t hindi pa nag-a-approve ang admin. Sasabihan ka namin.',
        'cancel_cover' => 'Kanselahin ang request',
        'ask_everyone_instead' => 'Walang sumagot? Tanungin na lang lahat',
    ],

    'todo' => [
        'heading' => 'Ano ang kailangan kong gawin?',
        'all_set' => 'Ayos ka na para ngayong araw. Salamat!',
        'shortcut_gear' => 'Humiram o magbalik ng gamit',
        'shortcut_schedule' => 'Ang schedule ko',
        'all_set_hint' => 'Wala kang kailangang gawin ngayon. Ipapakita namin dito kapag may kailangan sa iyo.',
        'accept' => 'Tanggapin',
        'other_choices' => 'Iba pang pagpipilian',
        'got_it' => 'Sige',
        'overdue' => 'Lampas na sa takdang araw',
        'duty_reply_hint' => 'Kaya mo bang mag-serve bilang :role?',
        'next_duty_hint' => 'Magse-serve ka bilang :role. Kita tayo roon!',
        'see_duties' => 'Tingnan ang mga duty ko',
        'cover_title' => ':count duty ang kailangan ng cover|:count duty ang kailangan ng cover',
        'cover_hint' => 'May kasamang hindi makakapag-serve. Kaya mo bang saluhin?', // TODO owner check
        'see_cover' => 'Tingnan kung sino ang kailangan ng cover',
        'gear_hint' => 'Pakibalik kapag tapos ka na.',
        'gear_overdue_hint' => 'Dapat naibalik na ito. Pakibalik ngayong araw.',
        'borrowed_since' => 'Mula :when',
    ],

    'home' => [
        'hi' => 'Hi,',
        'pinned_label' => 'NAKA-PIN · MULA SA ADMIN MO',
        'pinned_short' => 'NAKA-PIN',
        'private_label' => 'PARA SA IYO · MULA SA ADMIN MO', // TODO owner check
        'private_aria' => 'Mensahe para sa iyo', // TODO owner check
        'private_dismissed' => 'Sige. Wala na ang mensahe sa home page mo.', // TODO owner check
        'read_more' => 'Basahin pa',
        'read_less' => 'Paikliin',
        'count' => 'May :count kang gagawin ngayon|May :count kang gagawin ngayon',
        'position' => ':position SA :total',
        'next' => 'SUSUNOD: :title',
        'next_dated' => 'SUSUNOD: :title · :date',
        'this_week' => 'Ngayong linggo',
        'see_all' => 'Tingnan lahat',
        'nothing_week' => 'Walang duty sa susunod na 7 araw.',
        'confirmed' => 'Kumpirmado',
        'gear_title' => 'Mga gamit na hawak mo',
        'gear_count' => 'May :count kang hiniram na gamit|May :count kang hiniram na gamit',
        'gear_since' => 'Mula :when',
        'other_announcements' => 'Iba pang anunsyo',
        'no_announcements' => 'Wala pang ibang anunsyo ngayon.',
        'updates' => 'Mga update',
        'more' => 'Iba pa',
        'menu' => 'Menu sa ibaba',
        'home' => 'Home',
        'schedule' => 'Schedule',
        'covers' => 'Cover',
        'me' => 'Ako',
        'sidebar' => 'Menu sa gilid',
        'my_schedule' => 'Ang schedule ko',
        'days_off' => 'Mga araw na hindi ako makakapag-serve',
        'my_training' => 'Ang training ko',
        'my_profile' => 'Ang profile ko',
        'next_duty' => 'Susunod na duty', // TODO owner check
        'next_duty_empty' => 'Wala ka pang duty. Bibigyan ka ng admin ng branch mo.', // TODO owner check
        'next_duty_all' => 'Tingnan lahat ng duty ko', // TODO owner check
        'ask_today' => 'Kaya mo bang mag-serve ngayong araw?', // TODO owner check
        'ask_tomorrow' => 'Kaya mo bang mag-serve bukas?', // TODO owner check
        'ask_weekday' => 'Kaya mo bang mag-serve ngayong :day?', // TODO owner check
        'ask_date' => 'Kaya mo bang mag-serve sa :date?', // TODO owner check
        'reply_count' => ':count duty ang kailangan ng sagot mo.|:count duty ang kailangan ng sagot mo.', // TODO owner check
        'sub' => ':greeting, :name. :rest', // TODO owner check
        'hello' => ':greeting, :name',
        'from_admin' => 'Mula sa admin mo', // TODO owner check
        'todo_count' => ':count na gagawin', // TODO owner check
        'duties_count' => ':count na paparating|:count na paparating', // TODO owner check
        'col_role' => 'Role',
        'col_time' => 'Oras', // TODO owner check
        'answer' => 'Sagutin', // TODO owner check
    ],

    'unavailable' => [
        'borrowed_by_other' => [
            'title' => 'Hiniram ni :name',
            'detail' => 'Mula :when.',
            'next' => 'Pakiusapan siyang ibalik ito, o pumili ng ibang gamit.',
        ],
        'being_fixed' => [
            'title' => 'Inaayos',
            'detail' => 'Hindi pa puwedeng hiramin ang gamit na ito.',
            'next' => 'Sabihan ang admin mo kung kailangan mo ito agad.',
        ],
        'not_in_use' => [
            'title' => 'Hindi na ginagamit',
            'detail' => 'Tinanggal na ang gamit na ito sa listahan.',
            'next' => 'Pumili ng ibang gamit.',
        ],
        'other_branch' => [
            'title' => 'Pag-aari ng :branch',
            'detail' => 'Sa sarili mong branch ka lang puwedeng humiram ng gamit.',
            'next' => 'Mag-scan ng gamit mula sa sarili mong branch.',
        ],
        'due' => 'Ibalik bago ang :when.',
    ],

    'gear' => [
        'about' => 'Mga detalye', // TODO owner check
        'borrow_heading' => 'Hiramin ang gamit na ito', // TODO owner check
        'borrow_hint' => 'Nakapangalan ito sa iyo hanggang ibalik mo.', // TODO owner check
        'code_label' => 'Code sa ilalim ng sticker', // TODO owner check
        'stickers_pick' => 'Piliin ang gamit na gusto mong lagyan ng sticker, saka piliin ang Print gear stickers.', // TODO owner check
        'former_member' => 'isang dating miyembro',
        'branch' => 'Branch',
        'location' => 'Lokasyon',
        'status' => 'Status',
        'saving' => 'Sine-save…',
        'type_code' => 'I-type ang code',
        'type_code_instead' => 'I-type na lang ang code',
        'find_item' => 'Hanapin ang gamit',
        'start_camera' => 'Buksan ang camera',
        'stop_camera' => 'Isara ang camera',
        'borrowed_you' => 'Hiniram mo mula :when.',
        'how_is_it' => 'Kumusta ang gamit?',
        'tap_one' => 'Pindutin ang isa para ibalik.',
        'note_label' => 'Maglagay ng maikling note kung may problema (hindi required)',
        'note_hint' => 'Halimbawa: nawawala ang kaliwang cable.',
        'return_for_them' => 'Ibalik para sa kanila',
        'scan_title' => 'I-scan ang gamit',
        'scan_lead' => 'Itapat ang camera sa QR sticker, o i-type ang code na nakasulat sa ilalim nito.',
        'help_title' => 'Kailangan ng tulong?',
        'help_1' => 'Pindutin ang "Buksan ang camera" at payagan ang camera kapag nagtanong ang phone mo.',
        'help_2' => 'Hawakan nang steady ang phone mga 20 cm mula sa sticker hanggang sa bumukas ito.',
        'help_3' => 'Naka-block ang camera? Buksan ang settings ng browser mo, payagan ang camera para sa site na ito, tapos pindutin ulit ang "Buksan ang camera".',
        'help_4' => 'Hindi pa rin gumagana? I-type ang code sa ilalim ng sticker, gaya ng EQ-0012.',
        'not_found' => 'Hindi namin mahanap ang code na iyan. Tingnan ang mga numero sa ilalim ng sticker at subukan ulit.',
        'not_found_branch' => 'Hindi namin mahanap ang code na iyan sa branch mo. Tingnan ang mga numero sa ilalim ng sticker at subukan ulit.',
        'remind_subject' => 'Pakibalik ang :item',
        'remind_greeting' => 'Hello :name,',
        'remind_message' => 'Pakibalik ang :item sa audio team. Salamat!',
        'remind_action' => 'Tingnan ang dashboard ko',
    ],

    'notice' => [
        'sent' => 'Ipinadala :time', // TODO owner check
        'duty_time' => 'Duty: :time',
        'first_duty' => 'Una: :duty', // TODO owner check
        'more_duties' => 'at :count pa', // TODO owner check
    ],

    // Live notification pop-up (x-live-notices) and the bell badge.
    'live' => [
        'region' => 'Mga bagong notification', // TODO owner check
        'new' => 'Bago', // TODO owner check
        'open' => 'Buksan', // TODO owner check
        'close' => 'Isara', // TODO owner check
        'bell_label' => 'Notifications, :count hindi pa nababasa', // TODO owner check
        'bell_more' => 'May mga bagong notification.', // TODO owner check
        'bell_more_link' => 'Tingnan', // TODO owner check
        'more' => 'May iba pang bagong notification.', // TODO owner check
        'see_all' => 'Tingnan lahat', // TODO owner check
    ],

    // Account pages: nothing was saved, and page links under a long list.
    'account' => [
        'check_boxes' => 'Hindi pa na-save. Pakitingnan ang mga kahon na may pulang marka.', // TODO owner check
    ],

    'pager' => [
        'label' => 'Mga pahina', // TODO owner check
        'shown' => ':first hanggang :last ng :total', // TODO owner check
        'back' => 'Bumalik', // TODO owner check
        'next' => 'Susunod', // TODO owner check
        'page' => 'Pahina :page', // TODO owner check
    ],

    'notices_page' => [
        'no_unread_here' => 'Walang hindi pa nababasa sa pahinang ito.', // TODO owner check
        'unread_elsewhere' => 'May iba pang hindi nababasa sa ibang pahina.', // TODO owner check
        'unread_count' => ':count notification na hindi pa nababasa|:count notification na hindi pa nababasa', // TODO owner check
    ],

    'profile_page' => [
        'saved_details' => 'Na-save. Updated na ang mga detalye mo.', // TODO owner check
        'saved_password' => 'Na-save. Gamitin ang bagong password sa susunod mong pag-sign in.', // TODO owner check
        'saved_emails' => 'Na-save. Updated na ang pinili mo para sa email.', // TODO owner check
    ],

    // Admin reports page lists. Tagalog has no plural form here; "duty" stays English like the rest of the app.
    'reports' => [
        'duties_count' => ':count duty', // TODO owner check
        'people_count' => ':count tao', // TODO owner check
    ],
];
