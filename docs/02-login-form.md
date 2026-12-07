# Login form

In mode `form` the bundle renders a login page on the protected document URL. You can restyle it, extend it or replace
it completely.

## Which template is used

1. The template in the document property `password_template` (inheritable), if Twig can find it.
2. Otherwise `cors_document_auth.form.template` (default `@CORSDocumentAuth/login.html.twig`).

To change the default template for the whole project without configuration, override it in
`templates/bundles/CORSDocumentAuthBundle/login.html.twig`.

## Restyling the default template

Extend the default template and override only what differs. Colors, font and radius are CSS custom properties; the
`theme` block is rendered inside the template's `<style>` element:

```twig
{# templates/document-auth/customer.html.twig #}
{% extends '@CORSDocumentAuth/login.html.twig' %}

{% block theme %}
    :root {
        --document-auth-primary: #e30613;
        --document-auth-background: #1d1d1b;
        --document-auth-font: "Inter", sans-serif;
        --document-auth-radius: 0;
    }
{% endblock %}

{% block head %}
    <link rel="stylesheet" href="{{ asset('build/app.css') }}">
{% endblock %}

{% block logo %}
    <img class="document-auth__logo" src="/static/logo.svg" alt="Logo">
{% endblock %}
```

Use it per document by setting the property `password_template` to `document-auth/customer.html.twig`, or for all
documents with `cors_document_auth.form.template`.

| Custom property | Default |
| --- | --- |
| `--document-auth-primary` | `#1f2328` |
| `--document-auth-primary-text` | `#fff` |
| `--document-auth-background` | `#f4f5f7` |
| `--document-auth-surface` | `#fff` |
| `--document-auth-text` | `#1f2328` |
| `--document-auth-border` | `#c9ced6` |
| `--document-auth-error-background` | `#fdecec` |
| `--document-auth-error-text` | `#a4161a` |
| `--document-auth-radius` | `8px` |
| `--document-auth-font` | `system-ui, -apple-system, "Segoe UI", Roboto, sans-serif` |

Blocks: `title`, `stylesheets`, `theme`, `head`, `body_attributes`, `body`, `logo`, `heading`, `error`, `fields`,
`hidden_fields`, `submit`, `footer`.

> [!WARNING]
> If you override the `body` block, render `{{ block('hidden_fields') }}` inside your form. Without the form marker and
> the CSRF token field, the login is not processed.

## Writing your own template

A template that does not extend the default receives these variables:

| Variable | Content |
| --- | --- |
| `document` | the protected Pimcore document |
| `error` | the authentication exception of a failed login, otherwise `null` |
| `last_username` | the submitted username after a failed login, otherwise empty |
| `csrf_token` | the CSRF token, or `null` if CSRF protection is off |
| `form_marker` | name of the hidden field that marks the request as a login |
| `action` | URL to post the form to (the document URL) |

The form must `POST` the fields `_username`, `_password`, `_csrf_token` (if `csrf_token` is set) and a field named
after `form_marker` (any value) to `action`.

## Translations

The default template uses the translation domain `cors_document_auth` with the keys `cors_document_auth.title`,
`cors_document_auth.username`, `cors_document_auth.password` and `cors_document_auth.submit` (English and German are
included). Error messages use Symfony's `security` domain.

## Brute-force protection

Protect the login with Symfony's
[login throttling](https://symfony.com/doc/current/security.html#limiting-login-attempts): add `login_throttling` to
the `document_auth` firewall (requires `symfony/rate-limiter`).
