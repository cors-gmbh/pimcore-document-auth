# Configuration

All options are optional; without a `cors_document_auth` section the bundle uses HTTP basic auth.

## Reference

```yaml
# config/packages/cors_document_auth.yaml
cors_document_auth:
    mode: basic                     # "basic" or "form"
    realm: Site                     # realm of the basic auth challenge (mode "basic")
    form:
        template: '@CORSDocumentAuth/login.html.twig'
        csrf_protection: true
```

| Key | Default | Description |
| --- | --- | --- |
| `mode` | `basic` | Default login mode. `basic`: HTTP basic auth, the browser shows its login dialog. `form`: a login form is rendered on the protected document URL itself. Overridable per document with the property `password_mode`. |
| `realm` | `Site` | Realm sent in the `WWW-Authenticate` header (mode `basic`). |
| `form.template` | `@CORSDocumentAuth/login.html.twig` | Twig template of the login form (mode `form`). Overridable per document with the property `password_template`, see [Login form](02-login-form.md). |
| `form.csrf_protection` | `true` | Checks a CSRF token on login. Requires `framework.csrf_protection` to be enabled. |

## Choosing the login mode

Use `form` when the application sits behind another HTTP basic auth, for example on a load balancer or reverse proxy of
a staging system. Both would need the `Authorization` header, and the browser can fill it with only one set of
credentials. In `form` mode the login is kept in the session and the `Authorization` header stays untouched.

Set the mode per environment with a `when@` block:

```yaml
when@staging:
    cors_document_auth:
        mode: form
```

Editors can override it per document (and its children) with the property `password_mode`.

How the two modes behave:

| | `basic` | `form` |
| --- | --- | --- |
| Not logged in | `401` with `WWW-Authenticate: Basic realm="<realm>"` | `401` with the rendered login form |
| Wrong credentials | `401`, the browser asks again | `401`, the form with an error message |
| Successful login | the document is served | `303` redirect back to the document (Post/Redirect/Get) |

The login form responses are sent with `Cache-Control: no-store, private` and `X-Robots-Tag: noindex, nofollow`.

## Upgrading from the `http_basic` setup

Earlier versions were configured with `http_basic` on the `document_auth` firewall and an `InMemoryUser` password
hasher. That configuration keeps working. Switch to `custom_authenticators` as shown in the
[installation](../README.md#installation) to use the `mode` option. Sessions from the old configuration require a new
login once.
