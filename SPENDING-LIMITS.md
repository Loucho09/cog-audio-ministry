# SPENDING-LIMITS.md

Every service this project may pay for, and where to put a budget cap or alert.
The app itself calls no paid API (no AI, SMS, maps API key or payment provider). Costs come from hosting, the domain, and email.

Check this list when adding any new service. Update it in the same change.

| Service | Used for | Paid? | Where to set a cap or alert |
|---|---|---|---|
| Web host / VPS (not chosen yet; see `DEPLOY.md` §1) | Runs PHP, MySQL, queue worker, cron | Yes, monthly | Host billing panel: turn on billing alerts. On a VPS, pick a fixed-price plan with no auto-scaling or pay-per-use bandwidth. If the plan bills extra for bandwidth, set the overage alert or a hard cap. |
| Domain registrar (`<your-domain>`) | The site's domain | Yes, yearly | Registrar account: turn on auto-renew **and** a renewal reminder email, so it neither lapses nor renews at a surprise premium price. |
| Cloudflare (optional, `DEPLOY.md` mentions it as a proxy) | DNS, HTTPS proxy | Free plan | Stay on the Free plan. Billing → set a notification if any paid add-on (Argo, Workers paid, Images) is ever enabled. |
| Email: Gmail SMTP with an App Password (current plan in `DEPLOY.md`) | Join notifications, set-password links, duty reminders | Free (daily send limit ~500) | No bill, but a hard daily limit. Google Account → Security: watch for "sending limit exceeded" warnings. The app's throttles below keep volume low. |
| Email: Postmark / Resend / Amazon SES (only if you switch from Gmail; drivers exist in `config/services.php`) | Same as above | Yes, per email over the free tier | Postmark: Account → Billing → usage alerts. Resend: Settings → Usage → set plan limit, no overage plan. AWS SES: AWS Billing → Budgets → create a monthly budget with an email alert (for example 5 USD), and keep SES in sandbox until needed. |
| Object storage: Laravel Cloud bucket (only when `PHOTO_DISK` names one, for example `photos`; the default `public` keeps photos on the server for free) | Team photos, gallery photos and thumbnails | Yes, by usage (storage and requests) | Laravel Cloud billing settings: set a budget alert. Bucket → Metrics shows its operations. The app caches the thumbnail list, so a homepage visit does not call the bucket from the server. Uploads are 4 MB at most. |
| Backups (off-server copy, see `RUNBOOK.md`) | MySQL dumps and uploads | Depends on where you store them | If using cloud storage (Google Drive, Backblaze B2, S3), set its storage/billing alert and a lifecycle rule that deletes old backups. |
| Google Maps embed (contact section, only when an address is set) | Map on the homepage | Free (keyless embed, no API key) | Nothing to cap. If it is ever switched to the Maps JavaScript API with a key, set a quota and budget in Google Cloud Console → APIs → Quotas, and add the key to `.env`. |

## Rate limits in the app (protects mail volume and abuse)

Defined in `routes/web.php`, `routes/auth.php`, and `app/Providers/AppServiceProvider.php`.

| Route | Limit | Why |
|---|---|---|
| `POST /login` | `auth-attempts` limiter | Brute force |
| `POST /forgot-password`, `POST /reset-password` | `auth-attempts` limiter | Sends email |
| `POST /email/verification-notification` | 6 per minute | Sends email |
| `GET /verify-email/{id}/{hash}` (signed link) | 6 per minute | Link guessing |
| `POST /change-password`, `PATCH/DELETE /profile` | `password-change` limiter | Password checks |
| `POST /join` (public form, with honeypot) | `join-form`: 5 per minute per IP | Sends email to admins |
| `POST /roster/send`, `POST /roster/copy` | 10 per minute | Sends emails/notifications to many members |
| `POST /equipment/loans/{loan}/remind` | 30 per minute + once a day per loan | Sends email |
| Duty accept/decline, swaps, availability | 30 per minute | Write actions |
| `POST /roster/assign`, `/roster/guest`, `DELETE /roster/board/assignments/{id}` | 60 per minute | Admin board actions |
| Swap approve/reject, announcement unpin, settings, profile notification prefs | 30 per minute | Write actions |
| `POST /scan/code` | 10 per minute | Code guessing |
| Equipment borrow/return | 20 per minute | Write actions |
| `POST /notifications/{id}/read`, `POST /notifications/read-all` | 30 per minute (own counter, `notices`) | Write actions |
| Admin "View site" start/exit | 30 per minute (own counter, `site-preview`) | Session writes |
| `GET /notifications/live` | `live-notices`: 12 per minute | Polled |
| Admin panel login and uploads (Filament/Livewire) | Filament login throttle; Livewire upload throttle (60 per minute) | Built in |

Note: limits written as `throttle:N,1` with no name share one counter per signed-in user (or per IP for guests) across every such route, whatever the numbers. A busy member can therefore hit a limit sooner than the table suggests. Give a route its own counter with a third argument, for example `throttle:30,1,notices`.

Registration: there is no open signup. Accounts are created only by approving a join application.
