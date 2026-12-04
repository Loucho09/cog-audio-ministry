# QA full check: feature inventory (from code)

Built 2026-12-04 from `php artisan route:list --json`, `app/Filament/**`, `app/Policies/**`, `app/Http/**`, `app/Notifications`, `routes/console.php`, `resources/views` and `resources/js`. Nothing was run besides `route:list`.

Legend: columns are visitor | member | BA-own (branch-admin, own branch) | BA-other (branch-admin, another branch) | SA (super-admin). ✓ allowed, ✗ denied, n/a not applicable.

Global rules that drive the matrix:
- `Gate::before` (`AppServiceProvider`) returns true for `super-admin`, so SA passes EVERY policy ability, including member-only ones (see notes).
- A branch-admin without `branch_id` gets nothing (`hasAdminAccess()`, every `viewAny`).
- `auth` + `verified` on member routes; `EnsurePasswordChanged` forces `/change-password` while `must_change_password`.
- Filament `canAccessPanel` = `hasAdminAccess()` (SA, or BA with a branch). Members are redirected by `RedirectNonAdminsFromPanel`.
- Admin = `isAdminRole()` (BA or SA): admins never serve duties and get `dashboard-admin` instead of the member dashboard.
- Branch scoping: `BelongsToBranch::visibleTo()` in every Filament `getEloquentQuery`, plus `belongsToBranch` in policies.

## 1. Homepage and public pages
| Item | Route / name | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Homepage (hero 3D console, about, what we do, services, gallery, join, contact, team behind flag) | GET `/` home (`RedirectAuthenticatedFromHome`, `MinifyHtml`) | ✓ | ✗ (redirected to dashboard) | ✗ (redirect; ✓ in "View site" preview) | ✗ | ✗ (redirect; ✓ preview) | `app/Http/Controllers/HomeController.php`, `resources/views/welcome.blade.php`, `resources/views/components/home/*`, `components/hero/*` |
| Service calendar download | GET `/services/{service}/calendar.ics` (throttle 60/min, `ServiceIcs::available` else 404) | ✓ | ✓ | ✓ | ✓ | ✓ | `ServiceCalendarController.php`, `app/Support/ServiceIcs.php` |
| Sitemap | GET `/sitemap.xml` (no session) | ✓ | ✓ | ✓ | ✓ | ✓ | `SeoController.php` |
| robots.txt | GET `/robots.txt` | ✓ | ✓ | ✓ | ✓ | ✓ | `SeoController.php` |
| Health check | GET `/up` | ✓ | ✓ | ✓ | ✓ | ✓ | framework |
| Dev UX kit | GET `/dev/kit` (no middleware; 404 unless `app()->isLocal()`) | local only | local only | local only | local only | local only | `DevKitController.php`, `resources/views/dev/kit.blade.php` |
| Error pages 403/404/419/429/500/503 | n/a | ✓ | ✓ | ✓ | ✓ | ✓ | `resources/views/errors/*` |
| Alpine: gallery lightbox, impact counter, navbar menu, theme toggle, skeleton image, preview banner | n/a | ✓ | n/a | n/a | n/a | n/a | `components/home/gallery`, `home/impact`, `site/navbar`, `site/theme-toggle`, `skeleton-image`, `site/preview-banner` |
| JS: hero console (three.js), GSAP/Lenis effects, join button, next-service | n/a | ✓ | n/a | n/a | n/a | n/a | `resources/js/home/*`, `resources/js/console/*`, `reveal.js` |
| Site preview ("View site as visitor") start/exit | GET `/admin/preview-site`, POST `/admin/preview-site/exit` (`auth`, `can:preview-site`) | ✗ | ✗ | ✓ | ✓ (any BA with a branch) | ✓ | `SitePreviewController.php`, `app/Support/SitePreview.php` |

## 2. Join applications
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Join form page | GET `/join` | ✓ | ✓ | ✓ | ✓ | ✓ | `JoinApplicationController.php`, `resources/views/join/create.blade.php`, `components/join/*` |
| Submit application | POST `/join` (throttle `join-form`, honeypot `website`) | ✓ | ✓ | ✓ | ✓ | ✓ | `StoreJoinApplicationRequest.php` |
| Thanks page | GET `/join/thanks` | ✓ | ✓ | ✓ | ✓ | ✓ | same controller |
| Alpine `joinForm` (steps, scope) | n/a | ✓ | n/a | n/a | n/a | n/a | `resources/js/join-form.js`, `components/join/scope.blade.php` |
| Notify staff of new application (queued mail + bell) | internal | n/a | n/a | receives (own branch) | ✗ | receives | `app/Actions/NotifyStaffOfJoinApplication.php`, `NewJoinApplication.php` |
| Admin: applications list/view, approve, reject, branch (SA) filter | Filament `/admin/join-applications` index/view | ✗ | ✗ | ✓ | ✗ (query scoped) | ✓ | `app/Filament/Resources/JoinApplications/*`, `JoinApplicationPolicy`, `ApproveJoinApplication.php`, `RejectJoinApplication.php` |

Join form fields (`StoreJoinApplicationRequest`): `full_name` required string max80 two words; `age` nullable int 1-120; `contact_number` required `^9\d{9}$` (normalized); `email` required rfc max255 (lowercased); `facebook_url` nullable https url max255; `branch_id` required exists:branches; `roles` required array 1-5, `roles.*` enum JoinRole distinct; `special_events` boolean; `experience` required enum JoinExperience; `available_services` nullable array max50, each exists:services active AND same branch; `message` nullable max500; `consent` accepted; `website` honeypot (bots get a fake success before validation).

## 3. Auth and accounts
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Login | GET/POST `/login` (guest only, throttle `auth-attempts` + LoginRequest limiter) | ✓ | ✗ (redirect) | ✗ | ✗ | ✗ | `Auth/AuthenticatedSessionController.php`, `Auth/LoginRequest.php` (email, password required) |
| Logout | POST `/logout` | ✗ | ✓ | ✓ | ✓ | ✓ | same |
| Forgot password | GET/POST `/forgot-password` (guest, throttle) | ✓ | ✗ | ✗ | ✗ | ✗ | `Auth/PasswordResetLinkController.php` |
| Reset password | GET `/reset-password/{token}`, POST `/reset-password` | ✓ | ✗ | ✗ | ✗ | ✗ | `Auth/NewPasswordController.php` |
| Set-password invite email | `WelcomeSetPassword` (mail, queued, encrypted) | n/a | receives | receives | n/a | n/a | `app/Notifications/WelcomeSetPassword.php`, `Support/InviteToken.php` |
| Reset mail | `QueuedResetPassword` (mail, queued) | n/a | ✓ | ✓ | n/a | ✓ | `Notifications/QueuedResetPassword.php` |
| Forced password change | GET/POST `/change-password` (auth, throttle `password-change`) | ✗ | ✓ | ✓ | ✓ | ✓ | `Auth/ChangePasswordController.php`, `ChangePasswordRequest` (current_password required + current_password; password required confirmed different Password::defaults) |
| Confirm password | GET/POST `/confirm-password` (auth, throttle 6/min) | ✗ | ✓ | ✓ | ✓ | ✓ | `Auth/ConfirmablePasswordController.php` |
| Email verification prompt / verify / resend | `/verify-email`, `/verify-email/{id}/{hash}` (signed, throttle 6), POST `/email/verification-notification` | ✗ | ✓ | ✓ | ✓ | ✓ | `Auth/EmailVerification*.php`, `VerifyEmailController.php` |
| Register / open signup | not routed (approval-only) | n/a | n/a | n/a | n/a | n/a | `routes/auth.php` |
| Create super-admin (CLI) | `php artisan ministry:create-super-admin --name --email` | n/a | n/a | n/a | n/a | server operator | `app/Console/Commands/CreateSuperAdmin.php` |
| Alpine: login countdown + show password + caps lock, password-input, reset-password strength | n/a | ✓ | ✓ | ✓ | ✓ | ✓ | `auth/login.blade.php`, `auth/reset-password.blade.php`, `components/password-input.blade.php` |

## 4. Account settings and profile
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Settings page (language, theme, email-type switches) | GET/PATCH `/settings` (`auth` only; PATCH throttle 30) | ✗ | ✓ | ✓ | ✓ | ✓ | `SettingsController.php`, `UpdateAccountSettingsRequest` (locale in LOCALES, theme in THEMES, `emails` array limited keys, `emails.*` boolean), `app/Services/AccountSettings.php`, `resources/views/settings/edit.blade.php` |
| Profile edit (name, email) | GET/PATCH `/profile` (throttle `password-change`) | ✗ | ✓ | ✓ | ✓ | ✓ | `ProfileController.php`, `ProfileUpdateRequest` (name required max255; email; current_password) |
| Profile notifications toggle | PATCH `/profile/notifications` | ✗ | ✓ | ✓ | ✓ | ✓ | `UpdateNotificationPreferencesRequest` (`email_notifications` boolean) |
| Change password in profile | PUT `/password` (throttle 6/min) | ✗ | ✓ | ✓ | ✓ | ✓ | `Auth/PasswordController.php` |
| Delete own account | DELETE `/profile` (`canSelfDelete`: member/role-less only; password required; blocked with duty history) | ✗ | ✓ | ✗ (403) | ✗ | ✗ (403) | `ProfileController@destroy`, `profile/partials/delete-user-form.blade.php` |
| Alpine on profile forms (`show` toasts) | n/a | n/a | ✓ | ✓ | ✓ | ✓ | `resources/views/profile/partials/*` |

## 5. Roles and branches
| Item | Where | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Roles (`super-admin`, `branch-admin`, `member`) | Spatie | n/a | n/a | n/a | n/a | n/a | `database/seeders`, `User` (HasRoles) |
| Assign role action | `App\Actions\AssignRole` (used by `UserResource` create) | ✗ | ✗ | ✗ (`UserPolicy::assignRole` false) | ✗ | ✓ | `app/Actions/AssignRole.php` |
| Branch admin cap (1 per branch, 2 main) | `config/ministry.php` | n/a | n/a | n/a | n/a | enforced | `AssignRole`, `config/ministry.php` |
| Branches resource: list, create, edit, delete (blocked if main or has data) | `/admin/branches` | ✗ | ✗ | ✗ (nav hidden; policy `view` own only, create/update/delete false) | ✗ | ✓ | `app/Filament/Resources/Branches/*`, `BranchPolicy` |
| Branch fields | name required max255 unique; slug required max255 unique (create only); is_main (cannot unset last main); address, contact_number, email, facebook_url max255 | | | | | | `BranchResource.php` |
| Branch switcher (admin shell) | `AdminLinks::switcherBranches` | n/a | n/a | own only | ✗ | all | `app/Support/AdminLinks.php` |

## 6. Member home (dashboard)
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Member dashboard (my duties, needs reply, services by branch, training skills, borrowed gear, todo, announcements, pinned) | GET `/dashboard` (auth, verified) | ✗ | ✓ | n/a (gets admin home) | n/a | n/a (admin home) | `DashboardController.php`, `resources/views/dashboard.blade.php`, `partials/dashboard-*.blade.php`, `partials/member-b/*`, `partials/member-todo.blade.php`, `app/Support/MemberHome*.php`, `app/Services/MemberTodo.php` |
| Alpine: announcements/pinned `open`, duty-card cover steps | n/a | ✗ | ✓ | n/a | n/a | n/a | `partials/member-b/announcements`, `pinned`, `components/duty-card`, `duty-row` |
| Member shell (navigation, bell, user menu) | layout | ✗ | ✓ | ✓ | ✓ | ✓ | `layouts/app.blade.php`, `layouts/navigation.blade.php` |

## 7. Duties and roster (events, assignments)
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Accept duty | POST `/duties/{assignment}/accept` (`respond`: own duty, non-admin) | ✗ | ✓ own only | ✗ | ✗ | ✓ any (Gate::before, see notes) | `DutyResponseController.php`, `DutyAssignmentPolicy::respond` |
| Decline duty (+ reason) | POST `/duties/{assignment}/decline` | ✗ | ✓ own only | ✗ | ✗ | ✓ any (see notes) | `DeclineDutyRequest` (reason nullable in DECLINE_REASONS) |
| Events: list, create, view, edit, delete (locked after start) | `/admin/events*` | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Filament/Resources/Events/*`, `EventPolicy`, `app/Services/EventGenerator.php` |
| Event form | branch_id (SA only) required; service_id same-branch rule; name required max255; starts_at required; ends_at required after starts_at; notes max2000; dutySlots repeater (duty_role_id required + same-branch rule; quantity required) | | | | | | `EventResource.php` |
| Event assignments relation manager | event view/edit | ✗ | ✗ | ✓ | ✗ | ✓ | `Events/RelationManagers/AssignmentsRelationManager.php`, `DutyAssignmentPolicy` |
| Duty roles (seats): CRUD, bulk delete | `/admin/duty-roles*` | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Filament/Resources/DutyRoles/*`, `DutyRolePolicy` (name required max255 unique per branch; branch_id required SA only; sort_order; is_active) |
| Roster rules (assign, remove, decline reasons) | service | n/a | n/a | ✓ | ✗ | ✓ | `app/Services/DutyRosterService.php` |
| Duty reminders (day before, soon before) | scheduled `duty:send-reminders` every 5 min | n/a | receives | n/a | n/a | n/a | `app/Console/Commands/SendDutyReminders.php`, `DutyReminderService.php`, `DutyReminder` |
| Notifications DutyAssigned, DutyAccepted, DutyDeclined | queued, database + mail (mail by pref `EMAIL_DUTY`) | n/a | Assigned to member | Accepted/Declined to branch admins | ✗ | ✓ | `app/Notifications/Duty*.php` |

## 8. Week board
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Week board page | GET `/roster` (`viewAny Event`; `?branch=` other branch for BA -> `branchFor` exception -> redirect with error) | ✗ | ✗ (403) | ✓ | ✗ | ✓ any branch | `RosterBoardController@index`, `app/Services/WeekBoard.php`, `resources/views/roster/board.blade.php` |
| Assign member to seat | POST `/roster/assign` (throttle 60) | ✗ | ✗ | ✓ | ✗ | ✓ | `AssignSeatRequest` (event_id, duty_role_id, user_id required int exists), `Gate view Event` |
| Add guest to seat | POST `/roster/guest` | ✗ | ✗ | ✓ | ✗ | ✓ | `AssignGuestSeatRequest` (guest_name required max100) |
| Copy last week | POST `/roster/copy` (throttle 10) | ✗ | ✗ | ✓ | ✗ | ✓ | `BoardActionRequest` (week Y-m-d, branch int), `CopyWeekResult` |
| Undo assignment | DELETE `/roster/board/assignments/{assignment}` | ✗ | ✗ | ✓ | ✗ | ✓ | `Gate delete DutyAssignment` |
| Send to members | POST `/roster/send` (throttle 10) | ✗ | ✗ | ✓ | ✗ | ✓ | `WeekBoard::sendToMembers` |
| Alpine: tab, undo toast timer, guest search | n/a | n/a | n/a | ✓ | n/a | ✓ | `roster/board.blade.php` |

## 9. Swaps and covers
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Ask for cover (everyone / one person) | POST `/duties/{assignment}/cover` (`offerSwap`) | ✗ | ✓ own duty | ✗ | ✗ | ✓ any (see notes) | `DutySwapController@ask`, `AskCoverRequest` (who in everyone/one; person required_if one, exists:users; reason in list) |
| Offer swap | POST `/duties/{assignment}/swap` | ✗ | ✓ own | ✗ | ✗ | ✓ any (see notes) | `DutySwapController@store` |
| Claim open swap | POST `/swaps/{swap}/claim` (`claim`) | ✗ | ✓ (service rules) | per policy | ✗ | ✓ (see notes) | `DutySwapPolicy::claim`, `DutySwapService::coverableBy` |
| Ask everyone | POST `/swaps/{swap}/ask-everyone` | ✗ | ✓ owner | ✗ | ✗ | ✓ | `DutySwapController@askEveryone` |
| Cancel swap | POST `/swaps/{swap}/cancel` (`cancel`: offerer) | ✗ | ✓ owner | ✗ | ✗ | ✓ | `DutySwapPolicy::cancel` |
| Approve / reject cover | POST `/swaps/{swap}/approve`, `/reject` (`decide`) | ✗ | ✗ | ✓ | ✗ | ✓ | `CoverApprovalController.php` |
| Swaps admin list: filters status/branch; actions approve, reject, open board | `/admin/duty-swaps` (index only, `canCreate` false) | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Filament/Resources/DutySwaps/*`, `DutySwapPolicy` |
| Notification DutySwapUpdated | queued database+mail (pref `EMAIL_SWAPS`) | n/a | ✓ | ✓ | n/a | ✓ | `app/Notifications/DutySwapUpdated.php` |
| Alpine cover form / tracker | n/a | n/a | ✓ | n/a | n/a | n/a | `components/cover-form`, `cover-tracker`, `duty-card` |

## 10. Availability
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Mark unavailable (date, part, note) | POST `/availability` (throttle 30; policy `create`: role member, not admin) | ✗ | ✓ | ✗ | ✗ | ✓ via Gate::before (see notes) | `AvailabilityController.php`, `StoreAvailabilityRequest` (date Y-m-d today..+6 months; part enum; note max100), `AvailabilityService.php` |
| Remove entry | DELETE `/availability/{unavailability}` (`delete`: own) | ✗ | ✓ own | ✗ | ✗ | ✓ any (Gate::before) | `MemberUnavailabilityPolicy` |

## 11. Notifications and bell
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Notifications page | GET `/notifications` | ✗ | ✓ own | ✓ own | ✓ own | ✓ own | `NotificationController@index`, `notifications/index.blade.php` |
| Mark one read + redirect (URL sanitised: relative or app URL only) | POST `/notifications/{id}/read` (scoped to own notifications) | ✗ | ✓ | ✓ | ✓ | ✓ | `NotificationController@read` |
| Mark all read | POST `/notifications/read-all` | ✗ | ✓ | ✓ | ✓ | ✓ | same |
| Bell dropdown | component | ✗ | ✓ | ✓ | ✓ | ✓ | `components/notification-bell.blade.php`, `notification-item`, `notification-icon` (Alpine `open`, `unread`) |
| Email prefs per type | settings page | ✗ | ✓ | ✓ | ✓ | ✓ | `AccountSettings::EMAIL_TYPES` |
| Notification classes (all queued): AnnouncementPosted (db, mail optional), DutyAccepted, DutyAssigned, DutyDeclined, DutyReminder, DutySwapUpdated, GearReturnReminder (db + mail by pref), NewJoinApplication (mail; + db unless anonymous), QueuedResetPassword (mail), WelcomeSetPassword (mail) | n/a | n/a | n/a | n/a | n/a | n/a | `app/Notifications/*` (10 classes) |

## 12. Announcements and pins
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Announcements: list, create, edit, delete; filters branch (SA), status, pinned | `/admin/announcements*` | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Filament/Resources/Announcements/*`, `AnnouncementPolicy` |
| Announcement form | branch_id (SA only; null = all branches); recipient_id (private message; member must be in branch); title required max120; body required max2000; when (now/later); publish_at (future rule if later); expires_at (after rule); is_pinned (not persisted, `pinRule`); send_email; is_public (homepage) | | | | | | `AnnouncementResource.php` |
| Pin from admin | policy `pin` | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Services/AnnouncementPins.php` |
| Unpin | POST `/announcements/{announcement}/unpin` (`unpin`: recipient of a private message, or can pin) | ✗ | ✓ only own private message | ✓ | ✗ | ✓ | `AnnouncementPinController.php` |
| Fan-out to members (jobs) | `NotifyAnnouncementRecipients`, `SendAnnouncementChunk` | n/a | receives | n/a | n/a | n/a | `app/Jobs/*` |
| Publish scheduled/due announcements | scheduled `announcements:publish-due` every 5 min | n/a | n/a | n/a | n/a | n/a | `PublishDueAnnouncements.php`, `routes/console.php` |
| Homepage public announcements | `is_public` | ✓ read | ✓ | ✓ | ✓ | ✓ | `components/home/*` |
| Live preview in form | view | ✗ | ✗ | ✓ | ✗ | ✓ | `resources/views/filament/announcement-preview.blade.php` |

## 13. Duty response alerts
| Item | Where | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Admin gets alert when a member accepts/declines | `DutyAccepted`, `DutyDeclined` to branch admins | n/a | triggers by acting | receives | ✗ | receives | `DutyRosterService`, `app/Notifications/DutyDeclined.php`, `DutyAccepted.php` |
| Admin "replies" panel on admin home | `partials/admin-home/replies.blade.php` (Alpine `all`) | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Services/AdminHome.php`, `AdminTodo.php` |

## 14. Private messages
| Item | Where | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Send private message to a member (announcement with `recipient_id`) | Announcement form; `AnnouncementPolicy::messageMember` (member in own branch) | ✗ | ✗ | ✓ own-branch members | ✗ | ✓ | `AnnouncementResource.php` |
| Read own message (dashboard, bell) and dismiss (unpin) | member home | ✗ | ✓ own only | ✓ | ✗ | ✓ | `partials/member-b/*`, `AnnouncementPinController` |

## 15. Live notifications (pop-up)
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Poll for new notices (JSON ~every 20s; throttle `live-notices` 12/min per user; `after` uuid) | GET `/notifications/live` | ✗ | ✓ | ✓ | ✓ | ✓ | `NotificationController@live`, `LiveNoticesRequest`, `app/Support/LiveNotices.php` |
| Alpine `liveNotices` pop-up + script | component (member layout and Filament) | ✗ | ✓ | ✓ | ✓ | ✓ | `components/live-notices.blade.php`, `live-notices-script.blade.php`, `resources/js/live-region.js`, `resources/views/filament/live-notices.blade.php` |

## 16. Equipment and scanner
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Equipment: list, create, edit, delete; filters status/category/branch; bulk "print QR labels"; row actions markReturned, editItem, qrLabel | `/admin/equipment*` | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Filament/Resources/Equipment/*`, `EquipmentItemPolicy`, `LoansRelationManager.php` |
| Equipment form | name required max120; category required max60; branch_id required (SA; locked once loans exist); serial_no max100; location max120; status required (locked when on loan); last_checked_at <= now; notes max2000 | | | | | | `EquipmentItemResource.php` |
| Mark returned (admin action) | table action: condition required, note max500 | ✗ | ✗ | ✓ | ✗ | ✓ | `EquipmentItemResource`, `EquipmentLoanService` |
| QR label sheet | GET `/admin/equipment/labels` (auth, verified, `viewAny EquipmentItem`; outside Filament) | ✗ | ✗ (403) | ✓ | ✗ (scope) | ✓ | `EquipmentLabelController.php`, `equipment/labels.blade.php`, `app/Support/QrLabel.php` |
| Scanner page (camera) | GET `/scan` | ✗ | ✓ | ✓ | ✓ | ✓ | `EquipmentScannerController@index`, `equipment/scanner.blade.php`, `resources/js/equipment-scanner.js`, `equipment/parse-label.js` |
| Type a code | POST `/scan/code` (throttle 10) | ✗ | ✓ own branch only | ✓ | own branch only | ✓ any | `ScanCodeRequest` (code required max20, regex EQ-####), `EquipmentLookup` |
| Item page | GET `/e/{item:qr_token}` | ✗ | ✓ own branch (service check) | ✓ | ✗ | ✓ | `EquipmentScanController@show` |
| Borrow | POST `/e/{item}/borrow` (throttle 20) | ✗ | ✓ own branch | ✓ | ✗ | ✓ | `EquipmentLoanService::borrow` |
| Return | POST `/e/{item}/return` | ✗ | ✓ own loan | ✓ any loan in branch | ✗ | ✓ | `ReturnEquipmentRequest` (condition enum required; note max500) |
| Remind borrower | POST `/equipment/loans/{loan}/remind` (`remind`, throttle 30) | ✗ | ✗ | ✓ | ✗ | ✓ | `EquipmentLoanController.php`, `EquipmentLoanPolicy` |
| GearReturnReminder | queued notification | n/a | receives | n/a | n/a | n/a | `app/Notifications/GearReturnReminder.php` |
| Borrowed gear on dashboard | partial | ✗ | ✓ | n/a | n/a | n/a | `partials/dashboard-borrowed.blade.php` |

## 17. Training
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Skills catalog: list (read-only for BA), create/edit/delete (SA only) | `/admin/skills*` | ✗ | ✗ | ✓ view only | ✓ view only (skills are global) | ✓ | `app/Filament/Resources/Skills/*`, `SkillPolicy` (name required max120 unique; description max1000; sort_order int 0-65535; is_active) |
| Training records: CRUD; filters skill, level, member, date range | `/admin/training-records*` | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Filament/Resources/TrainingRecords/*`, `TrainingRecordPolicy`, `app/Services/TrainingRecordService.php` |
| Training form | user_id required; skill_id required; level required enum; trained_on required <= today; trainer_is_member; trainer_id required if member; trainer_name required max120 if not; notes max2000 | | | | | | `TrainingRecordResource.php` |
| My skills on dashboard | partial | ✗ | ✓ own | n/a | n/a | n/a | `partials/dashboard-training.blade.php` |

## 18. Reports
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Reports page (period filter, branch picker for SA, duty report) | GET `/admin/reports` (`canAccess` = hasAdminAccess; branch forced for BA) | ✗ | ✗ | ✓ own branch | ✗ (branchId ignored) | ✓ any/all | `app/Filament/Pages/Reports.php`, `app/Services/DutyReport.php`, `Support/ReportFilter.php`, `ReportRow.php`, `resources/views/filament/pages/*` |
| Filament export/import download routes | `/filament/exports/{export}/download`, `/filament/imports/{import}/failed-rows/download` | ✗ | owner only | owner only | owner only | owner only | Filament core (no Exporter/Importer classes found in `app/`) |

## 19. Gallery
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Gallery images: list, create, edit, delete, bulk delete; filters branch, published, pending approval | `/admin/gallery-images*` | ✗ | ✗ | ✓ own (+ view-only unassigned) | ✗ | ✓ | `app/Filament/Resources/GalleryImages/*`, `GalleryImagePolicy`, `Support/GalleryThumbnail.php`, `PublishGuard.php` |
| Gallery form | path FileUpload (required on create); title max255; alt_text required max255; branch_id (SA only); sort_order; is_published (SA only; BA uploads wait for approval) | | | | | | `GalleryImageResource.php` |
| Public gallery on homepage | published only | ✓ | n/a | n/a | n/a | n/a | `components/home/gallery.blade.php` |
| Backfill thumbnails | `php artisan gallery:thumbnails` | n/a | n/a | n/a | n/a | operator | `routes/console.php` |

## 20. Team
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Team members: CRUD, bulk delete; filters branch, published, pending approval | `/admin/team-members*` | ✗ | ✗ | ✓ own (+ view-only unassigned) | ✗ | ✓ | `app/Filament/Resources/TeamMembers/*`, `TeamMemberPolicy` |
| Team form | name required max255; role_title max255; photo_path upload; is_full_time; is_featured; sort_order; branch_id + is_published (SA only) | | | | | | `TeamMemberResource.php` |
| Public "Meet the Team" (config flag, default off) | homepage | ✓ if flag on | n/a | n/a | n/a | n/a | `components/home/*`, `config/ministry.php` |

## 21. Services
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Services: CRUD, bulk delete; filters branch, day, active | `/admin/services*` | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Filament/Resources/Services/*`, `ServicePolicy` |
| Service form | name required max255; branch_id required (SA only); day_of_week required; start_time required (slot rule); starts_on / ends_on; dutySlots repeater (duty_role_id required + same-branch rule, quantity required); is_active; sort_order | | | | | | `ServiceResource.php`, `app/Support/ServiceSchedule.php`, `ServiceLabel.php`, `ServiceFill.php` |
| Upcoming services on homepage and dashboard | public | ✓ | ✓ | ✓ | ✓ | ✓ | `app/Actions/UpcomingServices.php` |

## 22. Admin home and inbox
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Admin home (todo, replies, more, counts, branch switch) | GET `/dashboard` for admins | ✗ | n/a | ✓ | ✗ (other branch 403) | ✓ | `DashboardController::adminHome`, `resources/views/dashboard-admin.blade.php`, `partials/admin-home/*`, `app/Services/AdminHome.php`, `AdminTodo.php`, `AdminOverview.php`, `app/Actions/AdminDashboardData.php` |
| Filament home `/admin` (Overview) | GET `/admin` | ✗ | ✗ (redirect) | ✓ | ✗ (403 other branch) | ✓ | `app/Filament/Pages/Overview.php`, `Support/OverviewCounts.php` |
| Widgets (auto-discovered): AccountsAttention, BranchOverview, BranchStats, PendingApplications, RecentAccounts, SiteSetup (+ Filament AccountWidget) | `/admin` | ✗ | ✗ | ✓ | ✗ | ✓ | `app/Filament/Widgets/*`, `Support/SiteSetupChecklist.php` |
| Admin shell, mobile nav (Alpine), sidebar | layout | ✗ | ✗ | ✓ | ✓ | ✓ | `components/admin-shell.blade.php`, `admin-layout.blade.php`, `filament/mobile-nav.blade.php`, `filament/sidebar-footer.blade.php` |
| Admin login / logout | GET `/admin/login`, POST `/admin/logout` | ✓ | ✓ (then bounced) | ✓ | ✓ | ✓ | Filament `login()` |

## 23. User management
| Item | Route | visitor | member | BA-own | BA-other | SA | File |
|---|---|---|---|---|---|---|---|
| Users list/search; filters branch (SA), role | `/admin/users` | ✗ | ✗ | ✓ own-branch plain members only | ✗ | ✓ | `app/Filament/Resources/Users/*`, `UserPolicy`, `UserResource::getEloquentQuery` |
| Create user | `/admin/users/create` | ✗ | ✗ | ✗ (`UserPolicy::create` false; "review applications" shortcut) | ✗ | ✓ | `CreateUser.php`, `AssignRole` |
| Edit user (name, email) | `/admin/users/{id}/edit` | ✗ | ✗ | ✓ plain members of own branch (not self, not admins) | ✗ | ✓ | `EditUser.php` |
| Edit branch + role | form fields branch_id, role | ✗ | ✗ | ✗ (SA-only fields) | ✗ | ✓ | `UserResource.php` (branch nullable exists:branches; role required) |
| Set temporary password | action | ✗ | ✗ | ✓ own-branch plain members | ✗ | ✓ (not self) | `UserResource::canSetTemporaryPassword`, `UserPolicy::setTemporaryPassword` |
| Resend set-password email | action | ✗ | ✗ | ✗ | ✗ | ✓ | `UserResource.php` |
| Delete / bulk delete (refuses self, last super-admin, users with duty history) | actions | ✗ | ✗ | ✗ | ✗ | ✓ | `UserResource::deleteUser` |
| User form | name required max255; email required max255 unique; password required in temporary mode; password_mode (invite / temporary); branch_id; role | | | | | | `UserResource.php` |
| Approve application -> account + invite email | join-applications approve action | ✗ | ✗ | ✓ own branch | ✗ | ✓ | `ApproveJoinApplication.php`, `WelcomeSetPassword` |

## Scheduled, artisan and queue summary
| Command / job | Schedule | File |
|---|---|---|
| `duty:send-reminders` | every 5 min, withoutOverlapping | `app/Console/Commands/SendDutyReminders.php` |
| `announcements:publish-due` | every 5 min, withoutOverlapping | `app/Console/Commands/PublishDueAnnouncements.php` |
| `ministry:create-super-admin` | manual | `CreateSuperAdmin.php` |
| `gallery:thumbnails` | manual backfill | `routes/console.php` |
| `inspire` | manual | `routes/console.php` |
| Jobs `NotifyAnnouncementRecipients`, `SendAnnouncementChunk` | queued | `app/Jobs/*` |

## Alpine and JS index
Alpine: dropdown, modal, notification-bell, live-notices, password-input, navbar (mobile + user menu), theme-toggle, preview-banner, skeleton-image, home gallery lightbox, home impact counter, joinForm, equipmentScanner (+ busy submit guards on scan, scanner, return form), duty-card / duty-row (cover steps), admin-home todo/replies/more (show all), member-b announcements/pinned (open), roster board (tab, undo timer, guest search), login (countdown, caps lock), reset-password, profile forms (status), filament mobile-nav.
JS modules: `app.js`, `join-form.js`, `equipment-scanner.js`, `live-region.js`, `page-progress.js`, `reveal.js`, `scroll-lock.js`, `submit-guard.js`, `home/*`, `console/*`, `equipment/parse-label.js`.

## Permission matrix notes (suspicious or worth checking)
1. **Gate::before lets super-admin pass every ability**, including member-only ones: `respond` (accept/decline), `offerSwap`, `claim`, swap `cancel`, `MemberUnavailability::create/delete`, `unpin`. An SA POSTing to `/duties/{id}/accept|decline|cover|swap` for someone else's duty passes the policy, contradicting the intent in `DutyAssignmentPolicy` (non-admin, own duty only). Verify whether the services re-check.
2. `GET /dev/kit` has no auth middleware; protected only by `abort_unless(app()->isLocal(), 404)`. Confirm production `APP_ENV` hides it.
3. `GET /admin/equipment/labels` is a plain web route (not Filament) under `auth,verified`; it relies on `Gate::authorize('viewAny', EquipmentItem)` and the branch scope.
4. `SkillPolicy::viewAny` checks only `hasRole('branch-admin')` (no `branch_id !== null`), unlike every other policy. Skills are global, low impact.
5. `GalleryImagePolicy::view` and `TeamMemberPolicy::view` let any BA see records with `branch_id = null`; update/delete need own branch.
6. `/settings`, `/profile*`, `/notifications*` use `auth` only (no `verified`), unlike duty/roster routes. Likely intentional (Breeze), but unverified users can use them.
7. Form Requests with `authorize() => true` (AskCover, BoardAction, DeclineDuty, ReturnEquipment, ScanCode, StoreAvailability, StoreJoinApplication, Login): authorization lives in the controller or service. Roster, Swap, Response, Availability, Label and Remind call a Gate. `EquipmentScanController::show/borrow/return` and `EquipmentScannerController::code` rely on `EquipmentLoanService::mayUseBranch` / `EquipmentLookup`, not a Policy.
8. `AssignSeatRequest`, `AssignGuestSeatRequest`: `user_id`, `duty_role_id`, `event_id` only `exists` (global); same-branch enforcement is in `DutyRosterService`/`Gate view Event`, not the request. Worth a cross-branch test (member of branch B into branch A seat).
9. `AskCoverRequest.person`: `exists:users,id` is global; the cover-candidate branch check is in `DutySwapService`.
10. `Reports` and `Overview` branch scoping is done in services (`DutyReport`, `AdminOverview`), not a Filament query scope. Test with a forged `?branch=` as BA.
11. Mass assignment: `User` fillable = name, email, password only (role, branch_id, must_change_password set by actions) and `Branch` excludes `is_main`, `Announcement` excludes user_id/notified_at/recipient_id/pinned, `JoinApplication` excludes status/reviewed_*/user_id, `EquipmentItem` excludes qr_token. Sensitive fields that ARE fillable: `DutyAssignment` (status, user_id, assigned_by, branch_id), `DutySwap` (status, claimed_by, decided_by, branch_id), `EquipmentLoan` (user_id, returned_by_id), `TrainingRecord` (recorded_by_id, branch_id), `MemberUnavailability` (user_id, branch_id), and `branch_id` on nearly every model. Paths read only fill them from server code; not exhaustively verified.
12. Filament resources scoped by `visibleTo` or custom query: Announcements, DutyRoles, DutySwaps, Equipment, Events, Services, TrainingRecords, JoinApplications, GalleryImages, TeamMembers, Users. `Skills` (global, no branch) and `Branches` (policy only: BA sees own branch, nav hidden) have no `visibleTo`. No unscoped branch-owned resource found.
13. Widgets in `app/Filament/Widgets/*` are auto-discovered, but the Overview page comment says "no widgets". Confirm none renders unscoped (e.g. `BranchOverviewWidget`, `RecentAccountsWidget` for a BA).
14. `/filament/exports|imports` download routes exist but no Exporter/Importer class was found in `app/`.
15. `POST /login` and `POST /confirm-password` routes are unnamed (cosmetic).
16. `/join` honeypot: `isBot()` returns a fake success before validation (good). `/join` and `/join/thanks` are public by design; rate limiter `join-form`.
17. `/services/{service}/calendar.ics` is public; `ServiceIcs::available($service)` gates it with 404 (inactive/expired logic not read in detail).
18. `Gate::before` also means SA can use `/e/{item}/borrow` for any branch (`mayUseBranch` allows SA), which is likely intended.
