# Catalog
Status: Built

Destinations, hotels, packages, activities, taxes, countries and coupons, copied from online.

- Admin: the same CRUD screens as B2C. A record in use cannot be deleted.
- Vendor: the same front-view pages as B2C, only after an approved login.
- Top menu, Packages > Destination: lists every published place, in both designs. A place opens the Prebuild Packages page with
  only the packages whose location contains that place name. Country is not matched, activities are not shown.
  `DestinationMenuComposer` gives the list to the menu. With no published place, the item is hidden.
- Toggle, export and import on every list: see [Admin](02-admin.md).
