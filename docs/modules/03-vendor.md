# Vendor
Status: Built

## Screens (Cuba design)
Login (first page), sign-up, forgot password, set password, account status, dashboard, profile and
documents.

- `/` is the login page. The panel is under `/agent/...`.
- `/vendor/...` is the supplier panel. It is not used for B2B vendors.

## Two ways to become a vendor
| | Sign-up | Added by admin |
|---|---|---|
| First status | Pending | Approved |
| Documents | Required | Optional, can be added later |
| Password | Chosen at sign-up | Set by the vendor from an emailed link that expires |

## Sign-up fields
- Business name*, contact person*, mobile*, email*, password*
- PAN*, GST number (required only if registered), documents*, logo
- Address*, Area/Locality*, City/Village*, Landmark, District*, State*, Pincode*

The admin form has the same fields, except no password, and documents are not required.
It also has the vendor discount %, see [Pricing](06-pricing.md).

## Status
Pending -> Approved or Rejected (reason required). A rejected vendor can correct and resubmit.
The Active/Inactive toggle blocks or restores an approved vendor.

| Status | What the vendor sees after login |
|---|---|
| Pending | Status page, re-upload documents |
| Rejected | Status page with the reason, correct and resubmit |
| Approved and active | Full panel |
| Inactive | Message to contact Holiday Kart |

## Rules
- Only approved and active vendors reach the panel. This is checked on every request, not only at login.
- Login, sign-up and password links are rate limited.
- KYC files are private: PDF, JPG or PNG, size limited, owner or permitted admin only.
