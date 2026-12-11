# Tagalog strings (lang/tl)
Date: 2026-12-03
Status: accepted ("as you recommend", owner pre-approval for the overnight run); wording to be checked by the owner
Related: [[account-settings]], [[english-default-copy]], [[account-settings-interface]]

## What is translated (v1)
- `lang/tl/settings.php`: the whole Settings page.
- `lang/tl/terms.php`: member-facing groups only (tone, step, things, duty, swap, equipment, return_condition, training_level, duty_card, todo, home, unavailable, gear).
- `lang/tl.json`: the `__('...')` sentences used on the member dashboard, navbar and notification pages, plus Laravel's mail layout and password-reset email lines.
- `lang/tl/mail_text.php`: member email subjects and lines (added in S4).

## What stays English (fallback)
- Admin-only groups in `terms.php` (board, admin_home, inbox, overview, admin_form, join, announcement) and the Filament panel. Admins are expected to read English; a missing Tagalog key falls back to English per key (`app.fallback_locale = en`).
- Text still hardcoded in Blade (not yet inside `__()`) stays English until it is moved into `lang/en` (Backlog).
- The welcome/set-password email: the account is new, so its locale is always the default `en`.
- Visitor pages: always English.

## Style
Natural Taglish as used in Filipino church tech teams: "duty", "cover", "service", "branch", "admin", "schedule", "Settings" stay in English; sentences are Tagalog. Polite, warm, no slang.

## TODO owner check (unsure wording)
Search `TODO owner check` in `lang/tl/`. JSON files cannot hold comments, so `lang/tl.json` items are listed here:
1. `settings.emails.swaps_hint`: "Kapag may nagpapa-cover, may nag-alok mag-cover, o na-approve ang cover."
2. `terms.todo.cover_hint`: "May kasamang hindi makakapag-serve. Kaya mo bang saluhin?" ("saluhin" = take over).
3. `tl.json` "Regards,": "Salamat," (closing line on every email).
4. `tl.json` "Whoops!": "Naku!".
5. `tl.json` "Mark unavailable": "Markahang hindi available".
6. `mail_text.swap.what`: ":role sa :event, :when" (how a duty is named inside cover emails).
7. `mail_text.declined.message`: "Hindi makakapunta si :who (:role, :event, :when).:why Pakihanap ng kapalit." (admin email when a member declines).

### Added 2026-12-04 (duty response alerts) - NEEDS OWNER CONFIRMATION
Lines marked "TODO owner check" in `lang/tl/` as of 2026-12-04 (grep `TODO owner check` in `lang/tl/`):
8. `lang/tl/mail_text.php` line 47: ":role sa :event, :when" (how a duty is named in mail).
9. `lang/tl/mail_text.php` line 54: "Hindi makakapunta si :who (:role, :event, :when).:why Pakihanap ng kapalit." (decline mail, same wording as item 7; check both).
10. `lang/tl/mail_text.php` lines 59 and 60: "Tinanggap: :who, :role" (subject) and "Tinanggap ni :who ang :role para sa :event." (accepted mail).
11. `lang/tl/mail_text.php` line 72: "Mensahe para sa iyo: :title" (private message subject).
12. `lang/tl/terms.php` lines 147 to 149: "PARA SA IYO · MULA SA ADMIN MO" (label), "Mensahe para sa iyo" (aria label), "Sige. Wala na ang mensahe sa home page mo." (after "Got it").
13. `lang/tl/terms.php` line 237: "Ipinadala :time" (sent time on notifications).
Also in `lang/tl/` with the same marker and not listed above: `settings.php` line 35 (`swaps_hint`, item 1 above) and `terms.php` line 136 (`cover_hint`, item 2 above). Owner to confirm the group and whether they are new.

### Added 2026-12-04 (live notifications) - NEEDS OWNER CONFIRMATION
14. `lang/tl/terms.php` group `live` (lines 242 to 252, pop-up and bell; see [[live-notifications-decisions]]): "Mga bagong notification" (region), "Bago" (New), "Buksan" (Open), "Isara" (Close), "Notifications, :count hindi pa nababasa" (bell label), "May mga bagong notification." and "Tingnan" (bell more), "May iba pang bagong notification." (more), "Tingnan lahat" (See all). All marked "TODO owner check" in the file.

### Added 2026-12-11 (accounts redesign) - NEEDS OWNER CHECK
- New Tagalog lines are marked `TODO owner check` in `lang/tl/terms.php` and `lang/tl/settings.php`. Search that marker to find them. The owner must check the wording before launch. See [[accounts-platinum]] and [[accounts-platinum-look]].

### Added 2026-12-11 (Console emails) - NEEDS OWNER CHECK
- `lang/tl/mail_text.php`: "Hindi gumagana ang button? Buksan ang link na ito:" (under every email button) and the band labels "Anunsyo" and "Gamit". "Regards," (item 3 above) is no longer shown in emails. See [[email-console-design]].

### Added 2026-12-11 (regular volunteers) - TODO owner check
- `lang/tl/mail_text.php` `assigned_many` (batch "You have N duties" mail, see [[regular-volunteers]]):
  - `subject`: "May :count duty ka" (same wording for singular and plural)
  - `intro`: "Ito ang mga bago mong duty. Salamat sa pagse-serve."
  - `outro`: "Pakibuksan ang dashboard mo para tanggapin o tanggihan ang bawat isa."
- `lang/tl/terms.php` `notice.first_duty`: "Una: :duty" (bell line, first duty)
- `lang/tl/terms.php` `notice.more_duties`: "at :count pa" (bell line, count of the rest)
- `lang/tl/mail_text.php` `serving` (regular accepted, one date), TODO owner check:
  - `subject`: "Magse-serve ka: :role"
  - `message`: "Magse-serve ka bilang :role sa :event, :when. Hindi ka puwede? Buksan ang dashboard mo."
  - `intro`: "Magse-serve ka sa petsang ito. Tanggap na ito. Salamat sa pagse-serve."
  - `outro`: "Hindi ka puwede? Buksan ang dashboard mo at i-tap ang “Hindi ako puwede”."
- `lang/tl/mail_text.php` `serving_many` (regular accepted, several dates), TODO owner check:
  - `subject`: "{1} Magse-serve ka sa petsang ito|[2,*] Magse-serve ka sa mga petsang ito"
  - `message`: "{1} Magse-serve ka sa petsang ito. Hindi ka puwede? Buksan ang dashboard mo.|[2,*] Magse-serve ka sa mga petsang ito. May petsang hindi ka puwede? Buksan ang dashboard mo."
  - `intro`: "Tanggap na ang mga duty na ito. Salamat sa pagse-serve."
  - `outro`: "May petsang hindi ka puwede? Buksan ang dashboard mo at i-tap ang “Hindi ako puwede” sa petsang iyon."

### Added 2026-12-11 (phone messages) - TODO owner check
See [[phone-push]] and [[phone-push-decisions]]. Every line in `lang/tl/phone_push.php` is marked `TODO owner check`. Grouped:
- Offer card (`offer`): title "Tumanggap ng mga mensahe tungkol sa duty sa phone na ito", hint about seeing duties and reminders with the site closed.
- iPhone steps (`install`): title for iPhone, Share / Add to Home Screen step, open-from-home-screen step, "I-tap ang "I-on"" step, iOS 16.4 note.
- Buttons (`turn_on`, `turning_on`, `turn_off`, `turning_off`, `later`): "I-on", "Ino-on…", "I-off", "Ino-off…", "Hindi muna".
- Settings card (`settings`): heading "Ang phone na ito", intro (bell messages can show on this phone; emails unchanged), label, checking, on, off, blocked, unsupported, no-JavaScript note.
- Status messages: `now_on`, `now_off`, `not_allowed` (tap "I-on" again, then "Allow"), `blocked` (allow in browser settings), `unsupported` (try Chrome on Android or Safari on iPhone), `failed`, `too_many` (wait one minute).
- Test message (`test`): send button, sending, sent, not sent, phone is off, and the test message title "Gumagana!" and body.

### Added 2026-12-12 (duty alarm) - TODO owner check
See [[android-app]]. Every line in `lang/tl/alarm.php` is marked `TODO owner check`. English source: `lang/en/alarm.php`.
- Connect page (`connect`): title "Ikonekta ang phone na ito?", text, "Naka-sign in ka bilang :name.", button "Ikonekta ang phone na ito", busy "Kumokonekta…".
- Open step (`open`): title "Isang hakbang na lang", text, button "Buksan ang COG Audio", help with :minutes.
- From the app (`from_app`): title "Buksan ito mula sa app" and text. The text is also the error for a bad challenge.
- `home`: "Pumunta sa home".
- `refused`: "Hindi ito gumana. Kumonekta ulit mula sa app." (same message for a wrong, used or old code).

### Added 2026-12-12 (Android app screens) - TODO owner check
See [[android-app]]. Every line of `android/app/src/main/res/values-fil/strings.xml`; the English is in `values/strings.xml` there.
- alarm_title: Duty alarm
- alarm_about: Tumutunog bago ang bawat duty na tinanggap mo.
- early_title: Gaano kaaga tutunog
- early_two_hours: 2 oras
- early_one_hour: 1 oras
- early_half_hour: 30 minuto
- next_title: Susunod na alarm
- next_none: Walang naka-set na alarm. Kapag tumanggap ka ng duty, makikita rito ang alarm nito.
- next_unknown: Hindi pa nakuha ang mga duty mo. Susubukan ulit ng app kapag may internet.
- other_zone: Ibang time zone ang naka-set sa phone na ito. Ang oras ng alarm ay ang oras sa phone na ito.
- test: Subukan ang alarm
- test_set: Tutunog pagkalipas ng %1$d segundo. I-lock ang phone para makita ang itsura nito.
- background: Hindi tumutunog? Payagang tumakbo ang app sa background
- step_waiting: Hindi pa nakakonekta. Tapusin sa site, o i-on ulit ang alarm.
- step_connecting: Kumokonekta…
- step_failed: Hindi ito gumana. Tingnan ang internet mo at i-on ulit ang alarm.
- step_disconnected: Hindi na nakakonekta ang phone na ito, kaya hindi ito tutunog. I-on ulit ang alarm.
- missing_notifications: Naka-off ang notifications. Kung wala ito, hindi mo makikita ang alarm o ang button na Ihinto.
- missing_alarms: Naka-off ang mga alarm para sa app na ito, kaya hindi ito makakatunog.
- missing_full_screen: Naka-off ang full screen, kaya hindi mapupuno ng alarm ang naka-lock na screen. Tutunog pa rin ito.
- missing_fix: Buksan ang settings
- ringing_duty: Duty: %1$s
- ringing_arrive: Dumating nang %1$s
- ringing_stop: Ihinto
- ringing_snooze: Ulitin pagkalipas ng 10 minuto
- ringing_test: Test alarm
- ringing_test_detail: Ganito tutunog ang duty alarm mo.
- asking: Tinitingnan ang duty mo

Notes for the owner check:
- `%1$s` and `%1$d` are filled in by the app. Keep them when editing.
- Install steps and Settings part: see the slice 4 section below.

### Added 2026-12-12 (Android app, slice 4) - TODO owner check
See [[android-app]]. Site strings: `lang/tl/alarm.php` group `settings` (English: `lang/en/alarm.php`). App strings: `values-fil/strings.xml` (English: `values/strings.xml`).
- Settings card (`settings`): heading "Duty alarm", about "Tumutunog bago ang bawat duty na tinanggap mo, kahit naka-silent ang phone na ito.", this_phone "Ang phone na ito", on "Naka-on sa phone na ito", in_app "Sa app, puwede mong piliin kung gaano kaaga ito tutunog, subukan ito, o i-off ito.", open "Buksan ang alarm", newest "I-download ang pinakabagong app", newest_hint "Sasabihin ng app kapag may mas bagong version. I-download ito at buksan ang file. Mananatiling naka-on ang alarm mo.", needs_app "Kailangan nito ang COG Audio app sa phone na ito.", download "I-download ang app", have_it "Nasa akin na ang app", missing "Wala pa ang app sa phone na ito. Sundin muna ang mga hakbang dito.", missing_connected "Wala na ang app sa phone na ito, kaya hindi makakatunog ang alarm dito.".
- Install steps (`settings.steps`): download "I-tap ang "I-download ang app", tapos buksan ang file.", allow "Kung magtanong ang phone mo, payagan ang browser mo na mag-install ng apps.", sign_in "Buksan ang COG Audio at mag-sign in.", turn_on "Bumalik dito, i-tap ang "Nasa akin na ang app" at i-on ang alarm. Puwede ring pindutin nang matagal ang icon ng app at i-tap ang "Duty alarm"."
- New app strings: missing_volume "Naka-off ang tunog ng alarm sa phone na ito, kaya hindi mo maririnig ang duty alarm. Lakasan ang volume ng alarm, o i-off ang Do Not Disturb.", missing_volume_fix "Buksan ang sound settings", new_version "May mas bagong version ang app na ito.", new_version_get "Kunin ang bagong version".
- Notes: keep `%1$s` and `%1$d` when editing. The install steps and the newer-version lines are new in this slice; the other app strings are listed in the 2026-12-12 section above.
