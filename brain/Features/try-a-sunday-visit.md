# Try-a-Sunday visit

Added Dec 30, 2026 (owner picked it to bring in new members). Optional; the join flow and approval are unchanged.

- **Join form** (`components/join/form.blade.php`, step 3, `resources/js/join-form.js`): "Want to visit first?" select. One active service of the chosen church, or "No, I'm ready to join". Saved in the draft; cleared when the church changes.
- **Data**: `join_applications.visit_service_id` (nullable, null on service delete). Validated like `available_services` (active, same branch).
- **Visit date**: not stored. `JoinApplication::visitLabel()` = the service's next date after the application (`Service::nextOccurrence`).
- **Admins**: "Wants to visit first" on the join application view and in the staff email. The week board shows a "Visiting: Name" tag on that event (`App\Support\RosterVisitors`, pending or approved only). Admins add a guest seat with the board's existing guest feature if they want.
- **Applicant**: one "Visit first" line in the existing "We got your application" email. No new emails.
- Tests: `tests/Feature/Recruitment/TryASundayVisitTest.php`.
