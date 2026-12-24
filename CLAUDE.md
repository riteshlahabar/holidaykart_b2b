# Holiday Kart B2B - Project Rules

Read this file first, then `docs/README.md` and the doc of the module being worked on.
The user's global rules (`~/.claude/CLAUDE.md`) also apply. Where this file differs, this file wins.

## What this project is
- A clone of the online B2C project, plus B2B features for vendors.
- Status: online at https://b2b.holidaykart.online since 24/12/2026; go-live checks still open. Pending work: `docs/02-build-plan.md`.
- History of all work, by date: `docs/CHANGELOG.md`.
- **Vendor = travel agent** who books for their own customers. Prices are the B2C prices; the
  vendor pays them minus the discount % that admin sets for that vendor. The customer's PDF shows the full price.
- **Supplier** = the old `vendors` table in the online project (vehicle/package providers).
  Never mix the two. B2B vendors live in `b2b_vendors`.

## Booking rules (decided by the user)
- Only vendors and admin use the site. The customer never logs in or books; on-screen texts speak to the vendor.
- Order: booking saved as Pending -> payment -> Confirmed automatically -> PDF. There is no confirm button.
- No booking PDF for an unpaid or cancelled booking. The rule lives only in `TicketAccess`.
- The PDF carries the vendor's own logo and contact details.
- The vendor handles the booking, including driver and car details. Admin only views bookings.
- Screens, steps and prices stay as in B2C. Do not add features nobody asked for.
- Currency: the online rate, unless admin sets one. Each booking keeps its own rate.

## Hard limits
- `../holidayKart_online` is reference only. Never edit it.
- B2B is a separate website: own domain and own database. Never connect it to the live online database.
  - The B2B database starts from a copy of the online data, without the `customers` table.
  - New B2B tables use the `b2b_` prefix. Change cloned tables only by a new migration.
  - Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe` or the cloned seeders on the live B2B database.
  - Develop and test on a local copy. Back up before any live migration.
- Database setup is in `docs/03-database.md`. Follow it before first run.
- The SQL export holds real customer data and settings. Never commit, upload or share it.
- Never copy secrets, the `/admin/system/deploy` route, `laravel.log`, `2ntheme`, `_temp_html`
  or uploaded customer files from the online project.

## Architecture
- SOLID. One class, one responsibility.
- Modular monolith: new code goes in `Modules/<Name>/`, PSR-4, one ServiceProvider per module.
- Flow: Controller/Livewire -> Form Request -> Action -> Repository -> Model.
  Controllers only validate and delegate. Models stay thin.
- Modules talk through contracts (interfaces) or events, not each other's models.
- Every file under 300 lines. Cloned files over 300 lines are split when they are ported.
- No speculative code, fields or tables.

## Screens
- Admin: the cloned Holiday Kart admin panel, same look, with a separate **B2B Vendors** menu.
  (Project exception: this replaces the global Filament rule.)
- Vendor panel: **Cuba** design, Blade + Livewire. Source: `../Cuba design`. Copy only assets in use.
- `/` opens the vendor login page, with a "New vendor? Sign up" link below the form.

## CRUD - every master screen
- List, create, view, edit, delete.
- Each row: edit icon, delete icon, Active/Inactive toggle.
- Delete is guarded: a record in use is refused with a message to switch it off instead.
- Highlighted header, server-side pagination, sortable columns, search.
- Import and export in CSV, XLSX and XLS.
- Toggle, export and import come from `Modules/Shared/MasterData`; a new list needs one definition class.
- Exceptions: wallet ledger entries are never edited or deleted (post a reversal);
  bookings are cancelled, not deleted.

## Forms
- Required fields have a red asterisk (*).
- Per-field validation with field-specific messages.
- On failure, scroll to and highlight the first invalid field, message inline.

## Standard address - always these fields, this order
Address, Area/Locality, City/Village, Landmark, District, State, Pincode

## Localisation
- Store UTC, display Asia/Kolkata. Date `dd/mm/yyyy`, date-time `dd/mm/yyyy HH:mm`, everywhere.
- Money in new tables is integer paise, column suffix `_paise`. Never floats.
- Old tables use decimal rupees. Convert only in the one Shared money converter.

## Security - check before finishing any task
- SQL injection / raw interpolated queries, mass assignment without `$fillable`,
  missing authorization, committed secrets, unvalidated uploads, IDOR on `/{id}` routes.
- Every vendor query is scoped to the logged-in vendor.
- KYC files are stored on a private disk and served only through an authorized route.
- Photos and logos: PNG or JPEG, in the public uploads folder.
- Prices, routes, vehicles and add-ons are checked on the server. Never trust the browser's values.
- Run `composer audit` before every release.

## Working method
- Follow `docs/02-build-plan.md`. Run the full test suite after every change.
- With each change, update that module's doc and `docs/CHANGELOG.md`.
- Pricing, wallet, booking and payment need tests before they are marked done.
