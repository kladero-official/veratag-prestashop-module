# Changelog

All notable changes to the vera[tag] PrestaShop module are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-05

Initial release of the vera[tag] PrestaShop module.

### Added

- A **vera[tag]** menu in the PrestaShop Back Office, with General, Content, Synchronization and Settings pages.
- Domain verification through a verification file served by the module.
- Pull synchronization when the API key is saved, on request, and every 45 minutes through the `veratag:sync:due` console command.
- Optional authenticated push synchronization.
- Language-aware disclosures on the storefront, following either the site language or the visitor's preferred language, with a configured fallback.
- Render scripts kept in private storage and served from your own shop.
- A **Module setup** checklist for the encryption key, private storage, scheduled synchronization and, while push is enabled, the push authorization header.
- Removal of the connection, which deletes the locally stored disclosures, credentials, settings and render scripts.
- Encrypted storage of the API key and the push credential.
- Separate data and configuration for each shop in a multistore installation.

It requires PrestaShop 9.2.0 and PHP 8.4.
