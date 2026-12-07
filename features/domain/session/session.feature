@domain @document_auth_session
Feature: What a login opens and how long it lasts
    A login is kept in the session. It is bound to the username and the password it was made with: every request checks
    them against the credentials of the requested document, so the login opens every document with the same credentials
    and no other, and it ends as soon as an editor changes the credentials. The bundle has no logout; a login lasts as
    long as the session.

    Background:
        Given there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"
        And the document "/members" has the select property "password_mode" with the value "form"
        And there is a page "/members/news"
        And there is a page "/partners"
        And the document "/partners" is protected with the username "max" and the password "secret"
        And the document "/partners" has the select property "password_mode" with the value "form"
        And there is a page "/board"
        And the document "/board" is protected with the username "anna" and the password "board"
        And the document "/board" has the select property "password_mode" with the value "form"

    Scenario: A login opens every document with the same credentials
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the visitor opens "/partners"
        Then the visitor sees the document "/partners" as "max"

    Scenario: A login does not open a document with other credentials
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the visitor opens "/board"
        Then the visitor sees the login form without an error

    Scenario: A login does not open a document with the same username and another password
        Given there is a page "/archive"
        And the document "/archive" is protected with the username "max" and the password "archive"
        And the document "/archive" has the select property "password_mode" with the value "form"
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the visitor opens "/archive"
        Then the visitor sees the login form without an error

    Scenario: The login to another area replaces the first login
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the visitor logs in on "/board" with the username "anna" and the password "board"
        And the visitor follows the redirect
        Then the visitor sees the document "/board" as "anna"
        When the visitor opens "/members"
        Then the visitor sees the login form without an error

    # Suspected bug: the firewall checks the login of the session against the credentials of every requested protected
    # document and drops it from the session when they differ (UserProvider::refreshUser() throws, Symfony's context
    # listener removes the token and stores the session without it). Merely opening an area with other credentials,
    # e.g. following a link, therefore ends the login of the first area, as does a failed login there. Expected: only
    # a successful login to the other area replaces it (scenario above).
    @wip
    Scenario: Opening an area with other credentials keeps the first login
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the visitor opens "/board"
        Then the visitor sees the login form without an error
        When the visitor opens "/members/news"
        Then the visitor sees the document "/members/news" as "max"

    # Suspected bug: see the scenario above.
    @wip
    Scenario: A failed login to another area keeps the first login
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the visitor logs in on "/board" with the username "anna" and the password "wrong"
        Then the visitor sees the login form with the error "Invalid credentials."
        When the visitor opens "/members/news"
        Then the visitor sees the document "/members/news" as "max"

    Scenario: The login ends when an editor changes the password
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the document "/members" has the text property "password_password" with the value "changed"
        And the visitor opens "/members/news"
        Then the visitor sees the login form without an error
        When the visitor logs in on "/members/news" with the username "max" and the password "changed"
        And the visitor follows the redirect
        Then the visitor sees the document "/members/news" as "max"

    Scenario: The login ends when an editor changes the username
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the document "/members" has the text property "password_username" with the value "moritz"
        And the visitor opens "/members"
        Then the visitor sees the login form without an error

    Scenario: The login stays valid for the other documents when one of them gets new credentials
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the document "/members" has the text property "password_password" with the value "changed"
        And the visitor opens "/partners"
        Then the visitor sees the document "/partners" as "max"

    Scenario: A document whose protection was switched off is public, with or without a login
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the document "/members" has the bool property "password_enabled" with the value "false"
        And the visitor opens "/members"
        Then the visitor sees the document "/members"
        When a visitor opens "/members/news"
        Then the visitor sees the document "/members/news"

    Scenario: A visitor without the session cookie has to log in again
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        And the visitor loses the session cookie
        And the visitor opens "/members"
        Then the visitor sees the login form without an error

    Scenario: A login in mode "basic" opens documents in mode "form" with the same credentials
        Given the document "/partners" has the select property "password_mode" with the value "basic"
        When the visitor opens "/partners" with the basic auth username "max" and the password "secret"
        And the visitor opens "/members"
        Then the visitor sees the document "/members" as "max"
