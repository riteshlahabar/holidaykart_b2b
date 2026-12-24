# Admin
Status: Built

The cloned B2C admin panel: same look, menus, logins and permissions. Code: `Modules/Admin`.

- **B2B Vendors** menu: list, view, add, edit, approve, reject, Active/Inactive, guarded delete.
  Permission: `b2b_vendors`. See [Vendor](03-vendor.md).
- **Bookings and transfer bookings are view only**, with a vendor column and filter, and CSV export.
- Settings has a **Currency Rates** tab. See [Pricing](06-pricing.md).
- Media: PNG and JPEG only. Hero video: MP4 or WebM, 10 MB.
- Saved WhatsApp and Razorpay keys are never shown. An empty field keeps the old key.
- Only admins change SMTP. Database Health is for the super admin only.
- The deploy URL route is not copied.

## Suppliers
The B2C vendor panel (`/vendor/login`) is kept for suppliers. Code: `Modules/Supplier`.
Inactive suppliers cannot log in. Reset imported suppliers' passwords before go-live.
