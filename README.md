[![CORS - One system. Down to the Core.](https://raw.githubusercontent.com/cors-gmbh/.github/refs/heads/main/cors-banner.jpg)](https://cors.gmbh)

# cors/document-auth

Protects Pimcore documents with a username and password that editors set as document properties, either with HTTP
basic auth (default) or with a login form. Use it for staging previews, campaign pages or small members-only areas
without a user database.

> [!NOTE]
> Branch `2026.x` supports Pimcore 2026 only. For Pimcore 10–12 use branch `12.x`.

## Features

- Protection per document, inherited by its children, configured in the document's properties tab.
- Two login modes: HTTP basic auth or a login form rendered on the protected URL; default per project, override per
  document.
- Login form template that you can restyle with CSS custom properties and Twig blocks, or replace per document.
- One login grants access to all documents with the same credentials; changing a document's credentials ends existing
  logins.
- Edit mode and preview in Pimcore Studio stay accessible for logged-in Pimcore users.

## Requirements

| Package | Version |
| --- | --- |
| PHP | 8.4 or 8.5 |
| `pimcore/pimcore` | `^2026.2` |

## Installation

1. Require the bundle:

   ```bash
   composer require cors/document-auth
   ```

2. Register it in `config/bundles.php`:

   ```php
   return [
       // …
       CORS\Bundle\DocumentAuthBundle\CORSDocumentAuthBundle::class => ['all' => true],
   ];
   ```

3. Add the user provider, firewall and access-control rule to your `config/packages/security.yaml`:

   ```yaml
   security:
       providers:
           document_auth_provider:
               id: CORS\Bundle\DocumentAuthBundle\Security\UserProvider

       firewalls:
           # after the Pimcore Studio firewall
           document_auth:
               request_matcher: CORS\Bundle\DocumentAuthBundle\Security\RequestMatcher
               provider: document_auth_provider
               custom_authenticators:
                   - CORS\Bundle\DocumentAuthBundle\Security\DocumentAuthenticator

       access_control:
           # as the last entry
           - { path: ^/, roles: ROLE_USER, attributes: { '_firewall_context': 'document_auth' } }
   ```

The firewall only matches requests for documents with `password_enabled` set. The bundle registers the password
hasher for its users itself; you need no `password_hashers` entry.

## Usage

Set these properties on a document. The bundle ships them as predefined properties (*Document Auth: …*), so editors can
pick them in the properties tab in Pimcore Studio. All of them are inheritable, so a protected document also protects
its children.

| Property | Type | Description |
| --- | --- | --- |
| `password_enabled` | Checkbox | Enables the protection. |
| `password_username` | Text | Username. |
| `password_password` | Text | Password, stored as plain text in the property. |
| `password_mode` | Select (optional) | `basic` or `form`; overrides the configured default mode. Other values or an empty value use the default. |
| `password_template` | Text (optional) | Twig template of the login form (mode `form`), e.g. `document-auth/customer.html.twig`. |

Fill in both username and password: if one is empty, no login succeeds and the document stays locked. Requests from
Pimcore Studio (edit mode, preview) by a logged-in Pimcore user are not protected.

A login grants access to all documents with the same username and password. Documents with other credentials ask for a
new login.

## Documentation

- [Configuration](docs/01-configuration.md) – `cors_document_auth` options, choosing the login mode, upgrading from
  the old `http_basic` setup.
- [Login form](docs/02-login-form.md) – customizing or replacing the login template, translations, brute-force
  protection.

## Development

The repository doubles as a runnable Pimcore application on **Pimcore 2026 with Studio** (the
CORS bundle template: `Kernel.php`, `bin/console`, `config/`, `dev/`, `docker-compose.yaml`
including the shared `dev-compose` stack). The bundle itself is `src/`; everything else at the
repository root only serves the dev harness or the CI, and `.gitattributes` keeps it out of the
distributed composer package.

```bash
docker compose up -d
docker compose exec -T php composer install
docker compose exec -T php vendor/bin/pimcore-install \
    --install-profile='App\InstallProfile\StudioInstallProfile' \
    --admin-username=admin --admin-password=admin --no-interaction
```

Studio is then served at `https://cors-pimcore-document-auth.dev.localhost/pimcore-studio/`.
`config/packages/security.yaml` already contains the `document_auth` firewall, so any document
with the properties above is protected in the harness.

Pimcore 2026 refuses to boot without a registered instance: the instance identifier
(`cors-pimcore-document-auth`) is committed in `.env` (read by `config/license.yaml`), and
`PIMCORE_ENCRYPTION_SECRET` plus `PIMCORE_PRODUCT_KEY` go into your uncommitted `.env.local`.
CI reads the same values from the repository secrets `PIMCORE_ENCRYPTION_SECRET`,
`PIMCORE_INSTANCE_IDENTIFIER` and `PIMCORE_PRODUCT_KEY` (`.github/workflows/static.yaml`).

Static checks run the same way as in CI. This repository is public, so the shared rule set comes
from the public `coreshop/test-setup` package instead of the private `cors/dev`:

```bash
vendor/bin/ecs check src tests
vendor/bin/phpstan analyse
vendor/bin/psalm
```

Tests: the unit tests run without Pimcore. The functional tests send requests through Pimcore
routing, the `document_auth` firewall and the session of the installed dev harness (they create
and delete their own documents) and only run with `PIMCORE_FUNCTIONAL=1`:

```bash
docker compose exec php vendor/bin/phpunit --testsuite unit
docker compose exec -e PIMCORE_FUNCTIONAL=1 php vendor/bin/phpunit
```

The Behat features run on CoreShop's testing kit, see [Running the Tests](docs/running-the-tests.md).

## License

[MIT](https://opensource.org/license/mit), see [LICENSE.md](LICENSE.md).
