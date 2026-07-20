# SalonOS — Phase 1: Core Multi-Tenant Foundation

Laravel 12 + MySQL + Blade + Tailwind (CDN) + Spatie Laravel Permission v6.25 (Teams).
No Next.js / React / Vue / Filament.

## What's in this phase

Companies, Branches, Users, Roles, Permissions, Auth, Authorization,
Controllers, Blade views, Routes, Middleware, Seeders, Tests. No salon
modules (services, bookings, POS, etc.) yet — by design.

## 1. Install

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your MySQL credentials (`DB_DATABASE=salonos`, etc.), then
create the database:

```bash
mysql -u root -p -e "CREATE DATABASE salonos"
```

## 2. Migrate + seed

```bash
php artisan migrate:fresh --seed
```

This runs, in order: `PermissionSeeder` → `CompanySeeder` → `RoleSeeder` → `UserSeeder`.

Seed data created:

| User | Email | Password | Role | company_id |
|---|---|---|---|---|
| Super Admin | superadmin@salonos.com | password | Super Admin | `NULL` |
| Company Admin | admin@salonos.com | password | Company Admin | Demo Company's id |

## 3. Run it

```bash
php artisan serve
```

Visit `http://localhost:8000/login`.

## 4. Run the tests

```bash
php artisan test
```

Covers all 12 required scenarios: Super Admin CRUD on companies, Company
Admin scoping, cross-company isolation (403s), Manager/Cashier/Employee
permission boundaries, and unauthorized-route rejection.

## 5. Verify by hand in Tinker

```bash
php artisan tinker
```

```php
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

// --- Super Admin ---
$user = User::where('email', 'superadmin@salonos.com')->first();
$user->getRoleNames();
// => ["Super Admin"]

app(PermissionRegistrar::class)->setPermissionsTeamId(null);
$user->can('companies.create');
// => true

// --- Company Admin ---
$user = User::where('email', 'admin@salonos.com')->first();

app(PermissionRegistrar::class)->setPermissionsTeamId($user->company_id);
$user->getRoleNames();
// => ["Company Admin"]

$user->can('users.create');
// => true

$user->can('companies.create');
// => false
```

## Why the Spatie Teams setup matters here

- `config/permission.php` has `'teams' => true` and
  `'team_foreign_key' => 'company_id'`.
- The `roles` table has a nullable `company_id` column: `NULL` means a
  global role (only `Super Admin`), a real id means that role is scoped to
  one company. This is how `Company Admin` can exist once per company
  without name collisions.
- `app/Http/Middleware/SetPermissionsTeamId.php` runs on every web request
  and sets the team context from the logged-in user (`company_id`, or
  `null` for Super Admin) *before* any `@can` / `permission:` middleware
  check happens.
- Seeders and controllers explicitly call
  `app(PermissionRegistrar::class)->setPermissionsTeamId(...)` before every
  `assignRole()`, `syncRoles()`, or role-creation call — never relying on
  whatever context happened to be set before.

## Multi-tenancy isolation

Every controller that touches company-owned data (`BranchController`,
`UserController`, `RoleController`, `PermissionController`) either:
- filters queries by `where('company_id', $user->company_id)` for
  non-Super-Admins, or
- explicitly checks `$user->hasCompanyAccess($companyId)` on route-model-bound
  records and throws a 403 if it fails.

`CompanyController` itself is only reachable by whoever holds the
`companies.*` permissions — which, per the seeded role matrix, is Super
Admin only.

## Known limitations of this deliverable

This was generated in an environment without PHP/Composer/MySQL and without
access to Packagist, so none of `composer install`, `php artisan migrate`,
or `php artisan test` were actually executed here. The code follows Laravel
12 + Spatie v6.25 conventions exactly, but please run the commands above
yourself and let me know if anything needs adjusting — happy to fix.

Tailwind is loaded via the CDN `<script>` tag in `layouts/app.blade.php` for
simplicity in this phase. Swap to a proper Vite + `tailwind.config.js` build
whenever you're ready for production asset compilation.

## Phase 2 — Services, Categories & basic POS

Built on top of the Phase 1 core, with the same company/branch isolation
pattern (scoped queries + `hasCompanyAccess()` checks + Spatie Teams).

**New tables:** `service_categories`, `services`, `branch_service` (pivot —
which branches offer which service), `sales`, `sale_items`.

**New permissions** (added to `PermissionSeeder`, wired into the role
matrix in `RoleSeeder`):
`service_categories.{view,create,update,delete}`,
`services.{view,create,update,delete}`, `pos.access`,
`sales.{view,create,refund}`.

| Role | New access |
|---|---|
| Company Admin | full catalog + sales management, can refund |
| Manager | manage categories/services, run POS, view sales (no refund) |
| Cashier | view services, run POS, view sales (no refund) |
| Employee | view services only |
| Customer | unchanged |

**How the POS flow works** (`SaleController` + `resources/views/pos/create.blade.php`):
1. `/pos` shows the active, branch-assigned services for the cashier's own
   branch (or lets them pick a branch first, if their account isn't tied to
   one).
2. The cashier sets quantities, an optional discount/tax, and a payment
   method; a small vanilla-JS total updates live for UX only.
3. On submit, `SaleController::store` **re-reads every price server-side**
   from `services` scoped to the logged-in user's own `company_id` —
   submitted prices are never trusted, and a service id from another
   tenant is rejected with a 404 before any row is written.
4. A `Sale` + its `SaleItem` rows are created inside a DB transaction, with
   `service_name`/`unit_price` snapshotted onto each line so later catalog
   price changes never rewrite historical receipts.
5. `sales.refund` permission gates a separate action that flips `status`
   to `refunded` — no money actually moves, this is a status flag for now
   (real payment gateway integration would hook in here later).

**Demo data:** `ServiceSeeder` (run automatically by `DatabaseSeeder`)
creates a Hair/Nails category and three services attached to the demo
Main Branch, so `/pos` has something to sell right after
`migrate:fresh --seed`.

**New tests:** `tests/Feature/ServicesAndPosTest.php` covers category/service
creation, cross-company isolation on services, Employee being blocked from
POS and service management, a full POS checkout with a verified total
(3 × $15.00 − $5 discount + $2 tax = $42.00), a cross-tenant sale attempt
being rejected, and the Cashier-cannot-refund / Company-Admin-can-refund
boundary.

## Phase 3 — Staff & Schedules

Built on the existing `users` table — "staff" is just any company user who
isn't a Customer (`User::isStaff()`), extended with:

**New tables:** `staff_profiles` (title, bio, calendar color, hire date,
bookable flag — one-to-one with `users`), `staff_working_hours` (7 rows per
staff member, one per day of week, with a start/end time or an `is_off`
flag), `staff_time_off` (dated leave/holiday entries), `service_user`
(pivot — which services a staff member is qualified to perform).

**New permissions:** `staff.view`, `staff.update`, `schedules.view`,
`schedules.manage`.

**Access policy — the interesting part:**
- `staff.view`/`staff.update` follow the same company-scoping as everything
  else (Company Admin & Manager can edit staff profiles; Employee/Cashier
  can only view the directory).
- Schedules are different on purpose: **every staff member can always view
  and edit their own working hours and time off**, even with only the base
  `schedules.view` permission (Employee and Cashier both have it). Viewing
  or editing *someone else's* schedule additionally requires
  `schedules.manage` (Company Admin, Manager) — enforced in
  `ScheduleController::authorize()`, not just route middleware, since
  "allow self, else require a stronger permission" isn't expressible with
  `permission:` middleware alone.
- As with services and sales, `StaffController` and `ScheduleController`
  never trust a submitted service id or company id — qualified services
  are re-validated against the staff member's own `company_id` before
  `sync()`.

**UI:** a "Staff" nav item (directory + profile/qualified-services editor)
and a "My Schedule" nav item (self-service weekly hours + time off), hidden
for the global Super Admin since it has no company/schedule of its own.

**New tests:** `tests/Feature/StaffAndSchedulesTest.php` — profile +
qualified-service updates, an Employee blocked from editing another
Employee's profile, a staff member managing their own working hours, that
same staff member blocked from touching a colleague's hours, a Manager
successfully managing someone else's schedule, and cross-company staff
access rejected end to end (profile edit + schedule edit).

## Phase 4 — Appointments / Booking

Built on top of Staff & Schedules. A booking always resolves to exactly one
staff member, one service, one branch, and a time slot that's actually free.

**New table:** `appointments` (company/branch/staff/service, customer name +
phone since there's no CRM module yet, `starts_at`/`ends_at`, `status` —
booked/confirmed/completed/cancelled/no_show, `notes`, `created_by`, and a
nullable `sale_id` set once it's been checked out).

**New permissions:** `appointments.view`, `appointments.create`,
`appointments.update`, `appointments.delete`, `appointments.checkout`.

| Role | Appointments access |
|---|---|
| Company Admin | full CRUD + status changes + checkout |
| Manager | create/update/checkout, view all |
| Cashier | create/checkout, view all (front-desk role) |
| Employee | view only — own bookings by default, see below |

**Availability, not just a calendar.** `AppointmentController` computes real
open slots from three sources already built in Phase 3:
1. `staff_working_hours` — the staff member's shift for that weekday (no
   shift or a day marked off = no slots at all).
2. `staff_time_off` — any approved leave overlapping the slot blocks it.
3. Existing `appointments` for that staff member — no double-booking,
   checked with a standard interval-overlap query
   (`starts_at < requested_end AND ends_at > requested_start`).

Slots are generated in 15-minute steps and only offered if the full
service duration fits before the shift ends. The same `isSlotAvailable()`
check runs again server-side on submit — the slot list shown to the person
booking is a UX convenience, never trusted as the source of truth, so a
race between two people booking the same slot is still caught.

**Self-service visibility, same pattern as schedules:** anyone can always
view their own appointments. Viewing someone else's, or changing status,
requires `appointments.update` (or `appointments.checkout` for the
checkout action specifically) — the base `appointments.view` permission
that Employee holds only surfaces *their own* agenda, not the whole
branch's.

**Checkout, wired into the existing POS:** the appointment's `Checkout`
button creates a real `Sale` + `SaleItem` for that one service (same
snapshot pattern as walk-in POS sales), marks the appointment `completed`,
and stores the `sale_id` back on the appointment — so a booking now feeds
the same sales/receipts/refund flow as a walk-in, per the original ask.

**New tests:** `tests/Feature/AppointmentsTest.php` — a valid booking with
the correct computed `ends_at`, a booking rejected for falling outside
working hours, a rejected double-booking, a rejected booking during
approved time off, an Employee blocked from viewing a colleague's
appointment (but not their own), a full checkout producing a correctly
totaled `Sale` and a `completed` status, an Employee blocked from
checking out, and cross-company appointment access rejected.

## Phase 5 — Customers / CRM

**New table:** `customers` (company-scoped, name/phone/email/DOB/notes,
soft-deletable). **New columns:** `sales.customer_id` and
`appointments.customer_id`, both nullable FKs to `customers`.

**New permissions:** `customers.view`, `customers.create`,
`customers.update`, `customers.delete` — Company Admin full CRUD, Manager
view/create/update, Cashier view/create (front desk can add a walk-in as a
new customer on the spot), Employee view only.

**The point of this phase:** `customer_name`/`customer_phone` on `sales`
and `appointments` are kept as-is — they're a point-in-time snapshot, so a
receipt or appointment record still reads correctly even if a customer's
saved phone number changes later, or the customer record itself gets
soft-deleted. What's new is `customer_id`, a real link to a `Customer` row.
Both `SaleController::store` and `AppointmentController::store` now:
1. Accept an optional `customer_id`.
2. Re-look it up scoped to `where('company_id', $user->company_id)` — the
   same "never trust a submitted id from another tenant" rule as
   everywhere else. `tests/Feature/CustomersTest.php` has a test that
   submits another company's customer id and confirms it's silently
   dropped (falls back to the typed walk-in name) rather than linked.
3. If found, use the customer's saved name/phone as the snapshot instead
   of whatever was typed into the walk-in fields.

**UI:** POS and the appointment booking form both get a "Customer" picker
(existing customers, or "Walk-in" to type a name/phone like before) plus a
"+ New customer" link that opens the customer form and — via a
`return_to` query param — drops you back where you started with the new
customer pre-selected. A `Customers` nav item gives you a searchable
directory (name/phone/email) and a profile page showing each customer's
recent sales and appointments.

**New tests:** `tests/Feature/CustomersTest.php` — customer creation,
Employee blocked from creating but not viewing, directory search filtering
correctly, cross-company customer access rejected, a POS sale correctly
linked to a saved customer with the right snapshot, a cross-tenant
customer id being silently rejected on checkout, and an appointment booked
against a saved customer.

## Phase 6 — Recurring Appointments

**New table:** `appointment_series` — the recurrence rule itself
(company/branch/staff/service/customer, frequency, time, `starts_on`,
optional `ends_on`, status). **New column:** `appointments.series_id`,
linking each generated appointment back to the series that created it.
**No new permissions** — creating a series reuses `appointments.create`,
pausing/cancelling reuses `appointments.update`, since a series is still
conceptually "creating/updating appointments."

**Rolling generation, not an infinite loop of rows.** Appointments are
generated 8 weeks ahead at a time — once immediately when the series is
created, and kept topped up by a new `php artisan appointments:extend-series`
command (wired into `bootstrap/app.php` via `withSchedule()` to run weekly;
you still need the standard Laravel cron entry on the server —
`* * * * * php artisan schedule:run` — for that to actually fire). This
avoids ever pre-creating years of appointments for a series someone
cancels next week.

**Occurrence math, refactored for reuse.** The availability logic
(working hours + time off + no double-booking) that Phase 4 built into
`AppointmentController` is now `app/Support/AvailabilityChecker.php`, used
by both the one-off booking flow and the new
`app/Support/RecurringAppointmentGenerator.php`. Occurrence dates are
computed as an offset from the series' own `starts_on` (`starts_on + 7×n`
days for weekly, `14×n` for biweekly, `addMonthsNoOverflow(n)` for
monthly) rather than by repeatedly advancing a cursor — so there's no
drift, and calling the generator twice for the same series is naturally
idempotent (it checks for an existing appointment on that date before
creating another).

**Conflicts are skipped, never double-booked.** If a given occurrence's
slot is already taken — by another appointment, approved time off, or
outside the staff member's shift — that single occurrence is silently
skipped and the rest of the series continues. You get a summary count
("8 booked, 1 skipped due to a conflict") after creating a series.

**Pause vs. cancel:** pausing stops future generation but leaves already-
generated future appointments alone; resuming re-fills the horizon.
Cancelling a series also cancels every not-yet-happened appointment it
generated — completed/past ones are left untouched, since history
shouldn't change because the series stopped.

**New tests:** `tests/Feature/RecurringAppointmentsTest.php` — a weekly
series generating correctly-spaced appointments across the horizon, a
monthly series landing on the same day of month, a conflicting occurrence
being skipped rather than double-booking the slot, cancelling a series
only touching future appointments, the extend-series command being
idempotent on a second run and correctly skipping paused series, and
cross-company series access rejected.

## Phase 7 — Public Self-Booking Page

**No new table for the booking rule itself** — this reuses the exact same
`Appointment` model and `AvailabilityChecker` as internal bookings. **New
column:** `appointments.public_token` (nullable UUID, unique) — only set
on appointments booked through this public flow, giving an anonymous
visitor a private link to view/cancel their own booking without an
account. **No new permissions** — the whole flow is intentionally outside
the permission system entirely; there's no login.

**Routes live outside the `auth` group completely** — `GET /book/{company:slug}`,
`POST /book/{company:slug}`, `GET .../confirmation/{token}`,
`POST .../cancel/{token}` — findable by a company's existing `slug`
(already unique, already used for route model binding, no new field
needed). Every company gets one for free; the link is surfaced right on
the dashboard for Company Admin/Manager to copy and share.

**Same trust model as everywhere else, just guest-flavored.** A public
form is the least-trusted input surface in the app, so `PublicBookingController`
follows the same rule as every authenticated controller: every submitted
id (branch, service, staff) is re-fetched scoped to `where('company_id',
$company->id)` before use — a mismatched id 404s rather than silently
booking against the wrong tenant (tested). The actual availability check
is the identical `AvailabilityChecker::isSlotAvailable()` used by staff
and the recurring-series generator, so a slot that's unavailable
internally is unavailable here too.

**Customers are found-or-created by phone,** scoped to the company, so a
repeat visitor booking again doesn't spawn a duplicate `Customer` record —
their saved name is refreshed each time in case of a typo or a legal name
change.

**Write actions are rate-limited** (`throttle:10,1`) since this is the
only unauthenticated write surface in the entire app.

**New tests:** `tests/Feature/PublicBookingTest.php` — viewing the page
without logging in, a 404 for an inactive company, a full booking reaching
a confirmation page with a token and no `created_by`, a conflicting slot
correctly rejected, a repeat visitor reusing their customer record instead
of duplicating it, self-cancellation via the token link, a token from one
company correctly failing to resolve under a different company's slug,
and a booking attempt referencing another company's service/staff id
being rejected with a 404 rather than silently succeeding.

## Not yet built

Inventory/products alongside services in the POS, and per-company
reporting/analytics, are the two items still open.
