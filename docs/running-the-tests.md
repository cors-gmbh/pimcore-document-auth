# Running the Tests

The bundle is tested with Behat on top of CoreShop's testing kit (`coreshop/core-shop`'s TestBundle, see CoreShop's
"Testing Kit" docs). There is one profile:

| Profile   | Features          | Needs              |
|-----------|-------------------|--------------------|
| `default` | `features/domain` | MySQL, OpenSearch  |

The bundle has no Pimcore Studio part (no widgets, no Studio API, no frontend sources), so there is no `ui_studio`
profile and no workflow for it. Editors protect a document with the bundle's predefined properties in the properties
tab of Studio, which is Studio's own UI; the scenarios set the same properties through Pimcore's model and check that
Studio's API offers the predefined properties. The pages the bundle renders (the basic auth challenge, the login form,
the redirect after the login) need no browser either: the scenarios send their requests through the HTTP kernel of the
test app inside the Behat process, with a cookie jar of their own (`tests/Behat/Service/Visitor.php`). That runs
Pimcore's document routing, the firewalls of `config/packages/security.yaml`, the bundle's request matcher,
authenticator and user provider, the session and the rendered page exactly as a web server would, minus the web server
itself.

| Suite                                 | Feature                                                  | What it covers                                                                                                                               |
|---------------------------------------|----------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------|
| `domain_document_auth_protection`     | `features/domain/protection/protection.feature`          | Which documents are protected: the properties, inheritance and switching it off, folders, unpublished documents, incomplete credentials, snippets, links, hardlinks, sites, routes that are no documents |
| `domain_document_auth_basic_auth`     | `features/domain/basic_auth/basic_auth.feature`          | Mode `basic`: challenge and realm, right and wrong credentials, exact comparison, the session after a basic auth login, the mode per document and unknown modes |
| `domain_document_auth_login_form`     | `features/domain/login_form/login_form.feature`          | Mode `form`: the form on the document URL, cache headers, Post/Redirect/Get with the query, errors, CSRF, the form marker, a load balancer's basic auth, translations, templates per document |
| `domain_document_auth_session`        | `features/domain/session/session.feature`                | What a login opens (same credentials, children) and what it does not, when it ends (changed credentials, protection switched off, no session cookie) |
| `domain_document_auth_pimcore_users`  | `features/domain/pimcore_users/pimcore_users.feature`    | Edit mode and preview of a Pimcore user logged in to Studio, the Studio parameters without a Studio login, unpublished documents, deactivated users |
| `domain_document_auth_configuration`  | `features/domain/configuration/configuration.feature`    | `cors_document_auth`: defaults, validation, the mode, realm, CSRF protection and template of a project, the predefined document properties   |

Bundle-specific steps live in `tests/Behat` (namespace `CORS\Bundle\DocumentAuthBundle\Tests\Behat`, the PSR-4 entry
of the existing tests; PHPUnit only scans `tests/Unit` and `tests/Functional`), suites in
`tests/Behat/Resources/config/suites`. Everything else (contexts, profiles, lanes) comes from the kit. The test app is
the repository's own Pimcore application (`Kernel.php`, `config/`, `dev/`), configured for the tests in
`config/packages/test/document_auth.yaml` (`config/packages/test/config.yaml` is synced from the CORS bundle template
and stays as it is):

- Security: the test app uses `config/packages/security.yaml` of the dev harness, which sets up the provider, the
  `document_auth` firewall and the `access_control` entry as the [installation](../README.md#installation) tells a
  project to.
- Configuration: the test app has no `cors_document_auth` section, so it runs on the bundle's defaults (mode `basic`,
  realm `Site`). A scenario that needs another configuration sets it with "the project configures the document auth
  with:"; a test-only decorator of the authenticator (`tests/Behat/Security/ScenarioDocumentAuthenticator.php`) then
  hands every call to the authenticator the bundle's own extension and service definition build for that configuration
  (`tests/Behat/Service/AuthConfiguration.php`). FriendsOfBehat boots the kernel anew for every scenario, so the
  configuration ends with the scenario.
- Documents: the page controller of the dev harness (`dev/Controller/DefaultController.php`) renders every page; its
  template shows the path of the document and the username of a document login. Snippets are rendered by a test-only
  controller (`tests/Behat/Controller/SnippetController.php`). The login templates of the template scenarios live in
  `tests/Behat/Resources/views` (Twig namespace `@DocumentAuthBehat`) and `templates/document-auth/customer.html.twig`.
- Sessions: Symfony's mock file session storage, as in every test app of the kit. Pimcore's full page cache is off.
- The test app registers CoreShop's `CoreShopTestBundle` only, not CoreShop's core bundle: the bundle uses nothing of
  CoreShop, and the test app needs nothing of it but the kit. The Behat workflow of CI still calls
  `bin/console coreshop:install`, which the test environment answers with a placeholder command
  (`tests/Behat/Command/CoreShopInstallPlaceholderCommand.php`).

The PHPUnit tests of `tests/Unit` and `tests/Functional` (see the README) are independent of the Behat setup.

## Prerequisites

- `composer install` (pulls `coreshop/core-shop` in as a dev dependency, which ships the kit and its contexts;
  `coreshop/test-setup` brings Behat and the bootstrap of the Behat process).
- MySQL on `127.0.0.1:33306` (root/root) and OpenSearch on `http://127.0.0.1:19200`: the kit's defaults, the same
  servers CoreShop's own Behat setup uses. The bundle gets its own database `document_auth_behat` and index prefix
  `document_auth_behat_` (see `.testkit.env`), so it does not collide with CoreShop or other bundles on the same
  servers. Create the database once:
  `CREATE DATABASE document_auth_behat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`.
- The Pimcore registration in `.env.local` (`PIMCORE_ENCRYPTION_SECRET`, `PIMCORE_PRODUCT_KEY`, see the README).

## Install

From the bundle root (`K` is only a shorthand):

```bash
K=vendor/bin/coreshop-testkit
$K shell bin/console assets:install --symlink
rm -rf var/cache
cp .env.local var/.env.local.bak                  # pimcore-install appends to it, see below
$K shell vendor/bin/pimcore-install --no-interaction --skip-validation \
    --install-profile 'CoreShop\Bundle\TestBundle\InstallProfile\CoreShopTestInstallProfile'
cp var/.env.local.bak .env.local
git checkout config/bundles.php config/packages/doctrine_mapping_types.yaml   # see below
$K shell bin/console pimcore:deployment:classes-rebuild --force --create-classes
$K shell bin/console generic-data-index:update:index -r
```

`$K shell` runs a command with the kit's environment (`APP_ENV=test`, database DSN, index prefix, ...).
`pimcore-install` appends `DATABASE_URL` and friends of the test database to `.env.local`, which would point the dev
stack at it, hence the copy. It also rewrites `config/bundles.php` and `config/packages/doctrine_mapping_types.yaml`,
which the checkout restores. The bundle has no installer of its own, so there is no `pimcore:bundle:install` step.

## Run

```bash
$K run features/domain               # domain profile, no web server needed
$K all 1 everything                  # every profile there is, one lane
```

The kit picks the profile from the path; do not pass `-p` to `run`. Further arguments go to Behat, e.g.
`$K run features/domain/login_form --name="CSRF"`.

Scenarios tagged `@wip` describe what the bundle should do but currently does not (each has a comment starting with
"Suspected bug"); the profile excludes them. Run them with

```bash
$K run --tags='@wip' features/domain
```

CI runs the plain Behat invocation, which works locally as well:

```bash
$K shell vendor/bin/behat --strict --no-interaction -vvv -f progress --config behat.yml.dist -p default
```

## Local overrides

The committed settings use the kit's default ports (web server 9080, chromedriver 9515). The domain profile needs
neither, but `all` checks them. If they are taken on your machine, keep the overrides in two git-ignored files instead
of changing committed ones:

`.testkit.local.env`:

```bash
. "$TESTKIT_PROJECT_DIR/.testkit.env"
TESTKIT_HTTP_PORT_BASE=9559                 # lane 1 = :9560
TESTKIT_CHROMEDRIVER_PORT=10060
TESTKIT_CHROMEDRIVER_PORT_BASE=10060
TESTKIT_BEHAT_CONFIG_BASE=behat.local.yml
```

`behat.local.yml`:

```yaml
imports:
    - behat.yml.dist
```

Then select them with an absolute path before calling the kit: `export TESTKIT_CONFIG=$PWD/.testkit.local.env`.

## CI

`.github/workflows/behat_domain.yml` calls `behat.yaml` of `cors-gmbh/shared-workflows` with the `default` profile: a
mirror of the Behat workflow of `coreshop/workflow-collection` that takes the Pimcore registration
(`PIMCORE_ENCRYPTION_SECRET`, `PIMCORE_INSTANCE_IDENTIFIER`, `PIMCORE_PRODUCT_KEY`) as the explicit secret `env_local`
and the composer credentials (`COMPOSER_AUTH`, optional here: every dependency is public) as `composer_auth`, since
`secrets: inherit` does not reach a workflow of another organization.

## Further reading

- [Configuration](01-configuration.md): the `cors_document_auth` options and the login modes.
- [Login form](02-login-form.md): templates, translations, brute-force protection.
