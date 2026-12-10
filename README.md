<div align="center">
  <a href="https://vera-tag.com">
    <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="250">
  </a>

  <h1>AI content disclosures, seamlessly connected to PrestaShop.</h1>

  <p>
    The official <strong>vera[tag] PrestaShop integration</strong> by <strong>Kladero GmbH</strong>.<br>
    Synchronize disclosure data from vera[tag], manage your integration in PrestaShop,
    and deliver language-aware AI content disclosures to website visitors.
  </p>

  <p>
    <a href="https://vera-tag.com"><strong>Explore vera[tag]</strong></a>
    &nbsp;·&nbsp;
    <a href="#getting-started"><strong>Get started</strong></a>
    &nbsp;·&nbsp;
    <a href="#build-from-source"><strong>Build from source</strong></a>
    &nbsp;·&nbsp;
    <a href="#how-it-works"><strong>How it works</strong></a>
  </p>

  <p>
    <img alt="Release 1.0.0" src="https://img.shields.io/badge/release-1.0.0-0066FF?style=flat-square">
    <img alt="PrestaShop 9.2.0" src="https://img.shields.io/badge/PrestaShop-9.2.0-DF0067?style=flat-square&logo=prestashop&logoColor=white">
    <img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white">
    <img alt="License Academic Free License 3.0" src="https://img.shields.io/badge/license-AFL--3.0-002255?style=flat-square">
    <img alt="Source available" src="https://img.shields.io/badge/source-available-10B981?style=flat-square">
  </p>
</div>

![vera[tag] PrestaShop integration — product overview](docs/images/veratag-prestashop-banner.png)

> **Disclosure data belongs in one place.** Manage your AI content disclosures in the vera[tag] platform; let the PrestaShop integration take care of synchronization and delivery in your shop.

---

## At a glance

| Capability | Description |
| :-- | :-- |
| **Centralized disclosure management** | Connect a PrestaShop shop to its corresponding vera[tag] channel. |
| **Automatic synchronization** | Periodically fetch current disclosure data from the platform with a system cron job. |
| **Optional push updates** | Receive authenticated changes from vera[tag] without waiting for the next scheduled pull. |
| **Language-aware delivery** | Use the shop's page language or visitors' preferred languages, according to the configured mode and available disclosure translations. |
| **Content visibility** | Review synchronized content and disclosure-related issues in the PrestaShop Back Office. |
| **Integrated administration** | Manage connection settings, verification, synchronization, and disclosure status directly in PrestaShop. |

### Explore the admin experience

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/prestashop-general.png" alt="vera[tag] General page showing the channel and connection overview" width="100%"><br>
      <strong>01 — General</strong><br>
      <sub>Connection overview, channel information, and synchronization status.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/prestashop-content.png" alt="vera[tag] Content page with synchronized content and disclosure information" width="100%"><br>
      <strong>02 — Content</strong><br>
      <sub>Content overview, disclosure status, and render-script information.</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/prestashop-synchronization.png" alt="vera[tag] Synchronization page showing pull and push activity" width="100%"><br>
      <strong>03 — Synchronization</strong><br>
      <sub>Latest pull and push activity, with status and diagnostics.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/prestashop-settings.png" alt="vera[tag] Settings page with integration configuration" width="100%"><br>
      <strong>04 — Settings</strong><br>
      <sub>API connection, domain verification, optional push, language preferences, and module setup status.</sub>
    </td>
  </tr>
</table>

---

## Getting started

### Requirements

| For a PrestaShop installation | Requirement |
| :-- | :-- |
| **PrestaShop** | **9.2.0** exactly |
| **PHP** | **8.4** (the module declares `>=8.4.0 <8.5.0`) with the `curl`, `json`, `mbstring` and `sodium` extensions |
| **Server** | A working HTTPS site with friendly URLs, a database, a Back Office administrator, and shell access for one-time setup |
| **vera[tag]** | A vera[tag] account, a PrestaShop-enabled channel, and an API key |
| **Channel verification** | Follow the domain-verification instructions in the vera[tag] platform |

In a multistore installation, every connected shop needs its own origin (scheme, host and port). Shops that share an origin through different subdirectories are not supported.

> **Note:** Node.js is **not** required on a PrestaShop server. It is needed only if you want to build the module ZIP from this source repository.

### 1. Install the module

1. Download `veratag-prestashop-module-1.0.0.zip` from the [GitHub releases page](https://github.com/kladero-official/veratag-prestashop-module/releases).
2. In the Back Office, open **Modules → Module Manager → Upload a module** and upload the ZIP.
3. Select **Configure**.

Installation creates the module's database tables, registers its hooks, and adds the **vera[tag]** menu to the Back Office.

**Cloned or downloaded this GitHub source instead?** Don't copy the checkout into `modules/`. [Build the release ZIP](#build-from-source) and upload that: the ZIP has the `veratag/` folder layout and the autoload entry that PrestaShop expects.

### 2. Prepare the server (one-time)

The module cannot change web-server or cron configuration itself. Some steps are automatic and some need an administrator with server access:

| Step | Automatic? | What to do |
| :-- | :-- | :-- |
| Database tables | On installation | Nothing to do. |
| Encryption key | **Manual** | Provide `VERATAG_SECRET_KEY` (base64 of 32 random bytes) to both web and command-line PHP. Credentials are encrypted with it, and it must never be committed. |
| Private storage | **Manual, once** | `var/modules/veratag/` in the shop directory must be writable by the web and cron users. It must not be directly reachable over the web or execute scripts. |
| Friendly URLs | **Manual** | Enable HTTPS and friendly URLs, and regenerate the rewrite rules if needed. |
| System cron | **Manual, once** | Run `bin/console veratag:sync:due` every minute. Without it, the scheduled pull never runs. |
| `Authorization` header for push | **Manual** | Only needed for push. See [step 4](#4-choose-your-synchronization-setup). |
| Page cache | **Manual** | Exclude pages that carry disclosures from shared full-page caches, so that one visitor's language is not served to another. |

Generate the encryption key once:

```sh
php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
```

Store it in your server's secret manager or a restricted service environment, outside the document root. Back it up, and don't change it while encrypted credentials exist.

Create the private data directory (adjust the user and path to your installation):

```sh
sudo install -d -m 0750 -o www-data -g www-data /var/www/html/var/modules/veratag
```

Add the cron job for the web server user. Use your actual paths, and make sure the cron environment provides the same encryption key:

```cron
* * * * * cd /var/www/html && php bin/console veratag:sync:due --env=prod
```

The **Module setup** section in **Settings** shows the encryption key, the private storage and the scheduled synchronization, plus the push authorization header while push is enabled. While something needs action, select **Recheck setup** after fixing it. Web-server rules, directory protection and cache behavior still need to be checked on your server.

### 3. Connect your vera[tag] channel

1. Open **vera[tag]** in the Back Office menu.
2. Follow the connection instructions in the [vera[tag] platform](https://vera-tag.com) to obtain the API key for your channel.
3. Complete domain verification: under **Settings**, configure the verification file as instructed by the platform. The module serves it at `/.well-known/veratag-verify-{token}.txt`.
4. Save the API key under **Settings**. Saving the key starts the first pull synchronization.
5. Check **General** or **Synchronization** to confirm that the first pull succeeded.

### 4. Choose your synchronization setup

**Pull synchronization is the standard connection mechanism.** It runs when you save the API key, when you start it manually in the module, and every 45 minutes through the system cron job from step 2. An unsuccessful pull keeps the last successfully synchronized data.

For more immediate updates, you can **optionally configure push synchronization** under **Settings**. When it is enabled and configured, the platform sends authenticated updates to `POST /veratag/v1/push-api/receive`. This endpoint must be reachable from the platform. Push does not need the cron job, and the scheduled pull then acts as a regular catch-up.

<details>
<summary><strong>Push returns 401 Unauthorized? The <code>Authorization</code> header must reach PHP</strong></summary>

The platform authenticates each push with `Authorization: Bearer <secret>`. Some CGI/FastCGI and proxy setups do not pass that header on to PHP, so the receiver sees no credential and rejects the request.

For Apache with PHP-FPM or CGI:

```apache
CGIPassAuth On
```

or

```apache
SetEnvIf Authorization "(.+)" HTTP_AUTHORIZATION=$1
```

For nginx with FastCGI, in the PHP location:

```nginx
fastcgi_param HTTP_AUTHORIZATION $http_authorization;
```

Then check that a push succeeds.

</details>

### 5. Configure disclosure language

Under **Settings → Visitor Disclosure Language**, choose how the module selects the disclosure language:

- **Site-preferred:** Use the language of the shop page being viewed.
- **Visitor-preferred:** Consider the visitor's preferred browser language and the configured fallback.

The options become available once the channel's language settings have been synchronized. A disclosure is served in a selected language only when the relevant disclosure configuration contains the necessary information in that language.

### 6. Review the result

Use the **Content** page to review synchronized content and disclosure state, then open a matching storefront page. The module loads applicable disclosure data for the requested page, and its frontend renderer script draws the disclosures for visitors.

![Example of a vera[tag] disclosure displayed in a PrestaShop shop](docs/images/prestashop-frontend.png)

---

## How it works

The PrestaShop module connects your shop to the matching vera[tag] channel. Disclosure information is managed in the vera[tag] platform, synchronized into PrestaShop, and used to render the relevant disclosures for website visitors.

```mermaid
flowchart TD
    A["vera[tag] platform<br/>Channel & disclosure configuration"]
    B["Scheduled pull<br/>PrestaShop → vera[tag]"]
    C["Optional authenticated push<br/>vera[tag] → PrestaShop"]
    D["PrestaShop module<br/>Local disclosure storage"]
    E["Page request<br/>Match content & language"]
    F["Frontend renderer<br/>Visitor-facing disclosures"]

    A --> B
    A --> C
    B --> D
    C --> D
    D --> E
    E --> F

    classDef platform fill:#002255,color:#fff,stroke:#002255;
    classDef process fill:#F0F6FF,color:#002255,stroke:#99C2FF;
    classDef output fill:#0066FF,color:#fff,stroke:#0066FF;
    class A platform;
    class B,C,D,E process;
    class F output;
```

**Behind the scenes:**

1. **Connect** — An administrator configures domain verification and the channel API key.
2. **Synchronize** — The cron command fetches disclosure data when a pull is due; an optional authenticated push endpoint accepts platform-originated changes.
3. **Store** — The PHP persistence layer maintains local disclosure and synchronization records per shop in PrestaShop database tables.
4. **Resolve** — On a storefront page request, an output hook selects applicable disclosure data and determines the language according to the configured mode.
5. **Render** — The module serves the frontend rendering script from your own origin and supplies the applicable disclosure data to the page.

For further implementation detail, inspect [`src/php/Synchronization/`](src/php/Synchronization/), [`src/php/Frontend/`](src/php/Frontend/) and [`src/php/Persistence/`](src/php/Persistence/).

---

## Built for transparency

This repository contains the **readable PHP implementation**, the **React/TypeScript admin UI source**, the **public release builder**, and a **version-locked npm dependency graph**.

| What you can inspect | Where |
| :-- | :-- |
| Module entry point and lifecycle | [`veratag.php`](veratag.php) · [`src/php/Bootstrap/`](src/php/Bootstrap/) |
| Back Office routes, access checks and admin API | [`config/`](config/) · [`src/php/Host/`](src/php/Host/) |
| Public controllers (verification file, push receiver, render scripts) | [`controllers/front/`](controllers/front/) |
| Synchronization and render-script services | [`src/php/Synchronization/`](src/php/Synchronization/) · [`src/php/Renderer/`](src/php/Renderer/) |
| Disclosure matching and language selection | [`src/php/Frontend/`](src/php/Frontend/) |
| Persistence and database schema | [`src/php/Persistence/`](src/php/Persistence/) |
| Secret handling | [`src/php/Host/SecretBox.php`](src/php/Host/SecretBox.php) |
| React admin UI and styles | [`src/ui/admin/`](src/ui/admin/) |
| Public, standalone ZIP builder | [`scripts/build-zip-release.mjs`](scripts/build-zip-release.mjs) |
| Third-party dependencies and licenses | [`package-lock.json`](package-lock.json) · [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) |

### Security and service boundaries

- The module communicates with the configured vera[tag] backend using **HTTPS** and a restricted list of allowed hosts.
- The API key and the push credential are **encrypted at rest** (libsodium) with a deployment key, `VERATAG_SECRET_KEY`, that is not stored in the repository or the web root.
- Back Office requests require an authenticated employee with the matching permissions and a CSRF token; the push receiver uses a separate credential check and an explicit enable switch.
- The module can serve a **publicly reachable verification file** so the platform can verify continued site control.
- The frontend rendering script is downloaded by the module, kept in private storage, and served from your shop's own origin.
- An active connection requires the external vera[tag] service. It is **not** a standalone disclosure-management platform.

> **Handling credentials:** Never put real API keys, push secrets, verification tokens, or personal information in screenshots, GitHub issues, pull requests, or example configuration files.

For precise request behavior and data handling, consult the relevant PHP service classes. Before deploying, also review the applicable vera[tag] service terms and privacy documentation provided by Kladero GmbH.

---

## Build from source

Want to verify the public source or create your own installable ZIP? The repository includes everything needed for the **public release build**.

### Prerequisites

- **Node.js 22.13 or newer within version 22, or Node.js 24 or newer**, with npm
- An internet connection for the initial npm dependency installation

The ZIP build needs no Composer and no PHP.

### Build commands

```bash
# Install the exact dependencies from package-lock.json
npm ci

# Optional: lint the React/TypeScript admin UI
npm run lint:ui

# Compile the admin UI and create the installable ZIP
npm run zip:release
```

**Output**

```text
dist/
└── veratag-prestashop-module-<version>.zip
```

The command runs the TypeScript/Vite UI build and then the standalone ZIP packager at [`scripts/build-zip-release.mjs`](scripts/build-zip-release.mjs).

<details>
<summary><strong>What's inside the generated ZIP?</strong></summary>

```text
veratag/
├── veratag.php                    # Module entry point
├── autoload.php                   # Class loader
├── vendor/autoload.php            # Autoload entry that PrestaShop looks for
├── composer.json                  # Composer package kladero/veratag-prestashop-module
├── config/                        # Routes and services
├── controllers/                   # Public front controllers
├── views/                         # Back Office templates
├── src/php/                       # PHP implementation
├── assets/                        # Compiled admin UI and brand assets
├── logo.png
├── LICENSE
├── TRADEMARKS.md
└── THIRD_PARTY_NOTICES.txt
```

The PrestaShop module name is `veratag`, and the version comes from `package.json`.

</details>

<details>
<summary><strong>How reproducible is the release build?</strong></summary>

- `npm ci` installs dependency versions locked in `package-lock.json`.
- The Node.js ZIP writer sorts entries, normalizes text line endings, and uses fixed ZIP timestamps, so identical packaged inputs yield identical ZIP bytes.
- Vite output can still vary with the Node/npm version, operating system, or toolchain environment. Match the original build environment when comparing release hashes.
- The checked-in compiled admin assets are reference outputs; `npm run zip:release` rebuilds them from the included source.

</details>

### Repository map

```text
.
├── config/                      # PrestaShop routes and services
├── controllers/front/           # Verification, push and render-script controllers
├── views/                       # Back Office templates
├── assets/                      # Static assets + compiled admin UI
├── src/
│   ├── php/                     # Module implementation (PHP, PSR-4 classes)
│   │   ├── Backend/
│   │   ├── Bootstrap/
│   │   ├── Core/
│   │   ├── Frontend/
│   │   ├── Host/
│   │   ├── Persistence/
│   │   ├── Renderer/
│   │   ├── Reset/
│   │   └── Synchronization/
│   └── ui/admin/                # React + TypeScript + Vite
├── scripts/
│   ├── build-zip-release.mjs    # Standalone public release builder
│   └── package-module.mjs       # Deterministic ZIP writer
├── docs/                        # Changelog and images
├── veratag.php                  # Module entry point
├── composer.json                # Composer package definition
├── package.json                 # Build scripts and module version
├── package-lock.json            # Locked npm dependency graph
├── LICENSE
├── TRADEMARKS.md
└── THIRD_PARTY_NOTICES.txt
```

---

## FAQ

<details>
<summary><strong>Is a vera[tag] account required?</strong></summary>

Yes. The module connects a PrestaShop shop to a channel on the external vera[tag] platform. You need the relevant channel and API key to synchronize disclosures.

</details>

<details>
<summary><strong>Do I need to enable push synchronization?</strong></summary>

No. Pull synchronization runs independently. Push synchronization is an optional mechanism for receiving platform changes more directly.

</details>

<details>
<summary><strong>Do disclosures update automatically?</strong></summary>

Yes, once the one-time setup is done. The cron command runs every minute and pulls the disclosures of each shop every 45 minutes. Without that cron job, no scheduled pull happens. Push updates arrive without the cron job, once push is enabled and configured.

</details>

<details>
<summary><strong>Can I use a different PrestaShop version?</strong></summary>

No. The module supports PrestaShop 9.2.0 on PHP 8.4 only.

</details>

<details>
<summary><strong>Does my PrestaShop server need npm or Node.js?</strong></summary>

No. Node.js and npm are used only to build the release ZIP from source.

</details>

<details>
<summary><strong>Can I disconnect without uninstalling the module?</strong></summary>

Yes. **Remove connection** under **Settings** clears the local connection data. Uninstalling the module also removes its database tables. Remove the cron job when no shop uses the module anymore.

</details>

<details>
<summary><strong>What happens if my module version is no longer supported?</strong></summary>

The admin UI includes a compatibility check against the vera[tag] backend. When the backend reports an unsupported version, the module shows an update-required screen instead of opening the normal admin pages.

</details>

---

## Contributing and reporting issues

Source transparency is an important part of vera[tag]. You can inspect the implementation, reproduce the release build, and use this repository to discuss code-level issues or potential improvements. Please [open an issue](https://github.com/kladero-official/veratag-prestashop-module/issues) for bug reports. See [`docs/CHANGELOG.md`](docs/CHANGELOG.md) for release notes.

For a useful report, include your PrestaShop and PHP versions, the vera[tag] module version, the affected Back Office page or feature, and steps to reproduce the problem. **Redact all credentials and personal data.**

**Security issues:** Please report suspected vulnerabilities privately to Kladero GmbH through the [official company website](https://kladero.com), rather than publicly disclosing exploit details in an issue.

## Licensing and trademarks

The PrestaShop module is published under the **Academic Free License version 3.0 (AFL-3.0)**. See [`LICENSE`](LICENSE) for the complete license text.

Additional details:

- [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) lists relevant third-party components and their licenses.
- [`TRADEMARKS.md`](TRADEMARKS.md) explains the trademark and branding status of **vera[tag]** and **Kladero**.
- The module is an integration with the separately operated vera[tag] service. Publishing the module source does not mean that the service itself is part of this repository.

---

<div align="center">
  <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="155">
  <p><strong>Content transparency, connected.</strong></p>
  <p>
    Developed and maintained by <a href="https://kladero.com"><strong>Kladero GmbH</strong></a>.<br>
    <a href="https://vera-tag.com">vera-tag.com</a>
  </p>
</div>
