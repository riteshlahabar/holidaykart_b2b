# Admin
Status: Built

The cloned B2C admin panel: same look, menus, logins and permissions. Code: `Modules/Admin`.

- **B2B Vendors** menu: list, view, add, edit, approve, reject, Active/Inactive, guarded delete.
  Permission: `b2b_vendors`. See [Vendor](03-vendor.md).
- **Bookings and transfer bookings are view only**, with a vendor column and filter, and CSV export.
- Every master list has an on/off toggle, and export and import in CSV, XLSX and XLS. See below.
- **Package Price Changes** menu: raise or lower all package prices by a % for some booking dates.
  Permission: `packages`. Can always be deleted, because bookings hold their own price. See [Pricing](06-pricing.md).
- Settings has a **Currency Rates** tab. See [Pricing](06-pricing.md).
- Media: PNG and JPEG only. Hero video: MP4 or WebM, 10 MB.
- Saved WhatsApp and Razorpay keys are never shown. An empty field keeps the old key.
- Only admins change SMTP. Database Health is for the super admin only.
- The deploy URL route is not copied.

## Toggle, export and import
Lists: destinations, hotels, packages, package price changes, activities, trading countries, taxes, coupons, transfer spots, routes, vehicle
types, vehicles, suppliers, blog posts, blog categories, staff, B2B vendors. Bookings stay view only.

- The toggle shows Published/Draft where the edit page does, otherwise Active/Inactive.
- Import uses the exported file. A row with an ID changes that record, an empty ID adds one. One wrong row: nothing is saved.
- Rows are checked with the rules of the edit form. Only changed cells are saved. Limit: 1000 rows, 5 MB.
- Photos, taxes, itineraries, and route or vehicle prices are not in the file; use the edit page. A new activity is a Draft first.
- Passwords are never exported or imported. New staff and suppliers need a password set on the edit page.
  A new B2B vendor is approved and gets the password link by email, sent by the queue cron job.
- Switched-off staff are logged out and cannot log in. An inactive blog category is hidden from vendors.

Code: `Modules/Shared/MasterData`; one definition per list in `Modules/Admin/Masters`, `Modules/Pricing/Masters` and `Modules/Vendor/Masters`.

## Suppliers
The B2C vendor panel (`/vendor/login`) is kept for suppliers. Code: `Modules/Supplier`.
Inactive suppliers cannot log in. Reset imported suppliers' passwords before go-live.
