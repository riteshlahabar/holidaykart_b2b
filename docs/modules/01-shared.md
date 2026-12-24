# Shared
Status: Built

Building blocks used by every module.

- Files: `PrivateDocumentStore` for ID and customer documents (private, served only by an authorized
  route), `PublicImageStore` for logos (`public/uploads`). Logos are PNG or JPEG; documents may also be PDF.
- Currency: see [Pricing](06-pricing.md).
- `IndianDate` and the `NotBeforeToday` rule: "today" is the Indian date, not UTC.
- `public/js/date-field.js` shows every date box as dd/mm/yyyy, whatever the browser's language.
- `MasterData`: the Active/Inactive toggle, export and import of every admin list. See [Admin](02-admin.md).
- Security headers on every response.
