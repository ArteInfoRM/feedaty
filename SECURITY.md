# Security policy

## Private reporting

Report suspected vulnerabilities in the Tecnoacquisti.com® edition of Feedaty privately to [helpdesk@tecnoacquisti.com](mailto:helpdesk@tecnoacquisti.com). Include the module, PrestaShop and PHP versions, a minimal reproduction with synthetic data and the expected impact. Keep unpatched issues out of public tickets. Omit credentials, customer records and raw order payloads. If access becomes necessary, follow our [credential sharing instructions](https://www.tecnoacquisti.com/it/content/19-come-inviare-le-tue-password).

## Scope and updates

This policy covers the modified 8.5 branch for PrestaShop 8.x and 9.x (9.0 through 9.2). Use a PHP version supported by your installed PrestaShop version with cURL and a current CA trust store. Local testing used PHP 8.1, 8.4 and 8.5 on the combinations listed in the [compatibility table](README.md#compatibility-and-scope). No security support end date has been announced. Commercial support and applicable security updates are handled separately.

Check the [repository](https://github.com/ArteInfoRM/feedaty) and [change history](CHANGELOG.md) for fixes and upgrade instructions. Compare changes before replacing this edition with an official package. Preserve pending jobs and verify the scheduled worker after updates.

The storefront uses Feedaty as a trusted third-party provider of widget markup and JavaScript. Review this integration against your store's privacy and content security policies. Restrict access to order exports, the database and backups. If you previously used HTTP diagnostics, discuss secret rotation with Feedaty.
