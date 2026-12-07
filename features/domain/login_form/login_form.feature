@domain @document_auth_login_form
Feature: Login with the login form
    In mode "form" (set per document with the property "password_mode", inherited by the children) the bundle renders
    its login form on the URL of the protected document itself. The form posts back to the same URL; a successful login
    redirects there (Post/Redirect/Get) and keeps the login in the session. The Authorization header is not used, so a
    basic auth in front of the application keeps working.

    Background:
        Given there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"
        And the document "/members" has the select property "password_mode" with the value "form"
        And the language of the document "/members" is "en"

    Scenario: An anonymous visitor gets the login form on the document URL
        When a visitor opens "/members"
        Then the visitor sees the login form without an error
        And the login form posts to "/members"
        And the login form has a CSRF token
        And the username field of the login form contains ""
        And the response may not be stored by any cache
        And the response has the header "X-Robots-Tag" with the value "noindex, nofollow"

    Scenario: The login form keeps the requested URL with its query
        Given there is a page "/members/news"
        When a visitor opens "/members/news?page=2&sort=date"
        Then the visitor sees the login form without an error
        And the login form posts to "/members/news?page=2&sort=date"

    Scenario: A successful login redirects back to the requested URL
        Given there is a page "/members/news"
        When the visitor logs in on "/members/news?page=2" with the username "max" and the password "secret"
        Then the visitor is redirected to "http://localhost/members/news?page=2" with the status 303
        And the response may not be stored by any cache
        When the visitor follows the redirect
        Then the visitor sees the document "/members/news" as "max"

    Scenario: The login is kept in the session for the document and its children
        Given there is a page "/members/news"
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the visitor opens "/members"
        Then the visitor sees the document "/members" as "max"
        When the visitor opens "/members/news"
        Then the visitor sees the document "/members/news" as "max"

    Scenario Outline: Wrong credentials show the login form again with an error and the entered username
        When the visitor logs in on "/members" with the username "<username>" and the password "<password>"
        Then the visitor sees the login form with the error "Invalid credentials."
        And the username field of the login form contains "<username>"
        And the response may not be stored by any cache
        When the visitor opens "/members" again
        Then the visitor sees the login form without an error

        Examples:
            | username | password |
            | max      | wrong    |
            | moritz   | secret   |
            | Max      | secret   |

    Scenario: A login without a CSRF token is rejected
        When the visitor submits the login form of "/members" with the username "max" and the password "secret" without a CSRF token
        Then the visitor sees the login form with the error "Invalid CSRF token."
        When the visitor opens "/members" again
        Then the visitor sees the login form without an error

    Scenario: A login with a forged CSRF token is rejected
        When the visitor submits the login form of "/members" with the username "max" and the password "secret" with the CSRF token "forged"
        Then the visitor sees the login form with the error "Invalid CSRF token."

    Scenario: A post without the form marker is no login
        When the visitor submits the login form of "/members" with the username "max" and the password "secret" without the form marker
        Then the visitor sees the login form without an error
        And the username field of the login form contains ""

    Scenario: The basic auth of a load balancer in front of the application does not interfere
        When the visitor opens "/members" behind a load balancer that requires the basic auth username "proxy" and the password "proxy-secret"
        Then the visitor sees the login form without an error
        When the visitor logs in on "/members" with the username "max" and the password "secret" behind a load balancer that requires the basic auth username "proxy" and the password "proxy-secret"
        Then the visitor is redirected to "http://localhost/members" with the status 303

    Scenario: Basic auth credentials do not log in to a document in mode "form"
        When the visitor opens "/members" with the basic auth username "max" and the password "secret"
        Then the visitor sees the login form without an error

    Scenario: A document without a complete set of credentials rejects every login
        Given there is a page "/locked"
        And the document "/locked" is protected with the username "max" and the password ""
        And the document "/locked" has the select property "password_mode" with the value "form"
        And the language of the document "/locked" is "en"
        When the visitor logs in on "/locked" with the username "max" and the password ""
        Then the visitor sees the login form with the error "Authentication request could not be processed due to a system problem."

    Scenario: The login page is in English for an English document
        When a visitor opens "/members"
        Then the login page has the language "en"
        And the login page reads:
            | title          | Protected area |
            | heading        | Protected area |
            | username label | Username       |
            | password label | Password       |
            | submit button  | Log in         |

    Scenario: The login page is in German for a German document, the error message too
        Given the language of the document "/members" is "de"
        When the visitor logs in on "/members" with the username "max" and the password "wrong"
        Then the visitor sees the login form with the error "Fehlerhafte Zugangsdaten."
        And the login page has the language "de"
        And the login page reads:
            | title          | Geschützter Bereich |
            | heading        | Geschützter Bereich |
            | username label | Benutzername        |
            | password label | Passwort            |
            | submit button  | Anmelden            |

    Scenario: A document with a language the bundle has no translation for falls back to English
        Given the language of the document "/members" is "fr"
        When a visitor opens "/members"
        Then the login page has the language "fr"
        And the login page reads:
            | heading | Protected area |

    Scenario: The login template set on a document is used for it and its children
        Given the document "/members" has the text property "password_template" with the value "document-auth/customer.html.twig"
        And there is a page "/members/news"
        When a visitor opens "/members/news"
        Then the visitor sees the login form without an error
        And the login page contains the text "CUSTOMER"
        And the login page contains the text "--document-auth-primary: #e30613;"

    Scenario: A login template Twig does not know falls back to the default template
        Given the document "/members" has the text property "password_template" with the value "document-auth/missing.html.twig"
        When a visitor opens "/members"
        Then the visitor sees the login form without an error
        And the login page reads:
            | heading | Protected area |

    Scenario: A template of its own gets the documented variables and logs in
        Given the document "/members" has the text property "password_template" with the value "@DocumentAuthBehat/own_login.html.twig"
        When the visitor logs in on "/members" with the username "max" and the password "wrong"
        Then the visitor sees the login form with the error "Invalid credentials."
        And the login page contains the text "document: /members"
        And the login page contains the text "last username: max"
        And the login page contains the text "action: /members"
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        Then the visitor is redirected to "http://localhost/members" with the status 303

    Scenario: A template that replaces the body block and renders the hidden fields logs in
        Given the document "/members" has the text property "password_template" with the value "@DocumentAuthBehat/custom_body.html.twig"
        When a visitor opens "/members"
        Then the visitor sees the login form without an error
        And the login page contains the text "Members only"
        And the login form has a CSRF token
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        Then the visitor is redirected to "http://localhost/members" with the status 303
