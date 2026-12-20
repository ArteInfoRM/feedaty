# Changelog

## [8.4.1] - 2026-12-20

Modified edition for PrestaShop 8.x (declared range 8.0 through 8.9).

- Added a default-on external media consent setting for shops with Art Cookie Choices Pro enabled.
- Deferred browser widgets and the SDK until permission is available, including dynamically inserted widgets. Revocation after SDK loading reopens the page.
- Kept local ratings, review text and the order worker independent of browser consent.

## [8.4.0] - 2026-12-20

Modified edition by Tecnoacquisti.com® for PrestaShop 8.x (declared range 8.0 through 8.9), based on Feedaty.com 8.3.12. Review local changes before installing an official update.

- Added English and Italian update warnings in the module description and configuration screens.
- Carried over HTTPS validation, disabled diagnostic uploads, bounded timeouts, 36-hour caching and a seven-day fallback.
- Added storage setup for installation and upgrade, plus a CLI worker with shop-specific order selection. Configure a scheduled task for each shop.
- Masked the stored merchant secret and moved CSV downloads to a temporary stream.
- Validate product IDs before placing them in widgets and avoid calling the browser SDK when it is unavailable.

## Upstream release history

Summarized in English from the Feedaty.com changelog.

- **8.3.12** (2024-07-02) Reloaded widgets on combination changes and fixed widget activation.
- **8.3.11** (2024-05-29) Used parent product details for combinations and CSV exports. Fixed CSS registration.
- **8.3.11 beta** (2024-05-17) Used parent product names and fixed CSS registration.
- **8.3.10 beta** (2024-02-15) Changed cURL constant handling.
- **8.3.9** (2024-02-12) Removed TLS 1.0 and the staging URL.
- **8.3.8** (2024-01-26) Changed order hooks, added history recording and extended caching to 24 hours.
- **8.3.7** (2024-01-26) Updated the order hook.
- **8.3.6** (2023-11-28) Removed the trial request from the landing page.
- **8.3.5** (November 2023) Improved handling of empty responses, validation and star previews.
- **8.3.4** (2023-11-15) Checked the product filter return value.
- **8.3.3** (2023-11-07) Checked image data in API calls and exports.
- **8.3.2** (2023-07-26) Fixed product carousel activation.
- **8.3.1** (2023-06-01) Required protocol and status selections.
- **8.3.0** (2023-05-18) Added PrestaShop 8 support.
