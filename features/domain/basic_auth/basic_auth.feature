@domain @document_auth_basic_auth
Feature: Login with HTTP basic auth
    In mode "basic" (the bundle's default) a protected document answers an anonymous visitor with an HTTP basic auth
    challenge, and the browser sends the username and password the visitor enters with the request. The bundle compares
    them with the plain text properties "password_username" and "password_password" of the document.

    Background:
        Given there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"

    Scenario: The challenge names the configured realm and has no body
        When a visitor opens "/members"
        Then the visitor is asked for basic auth credentials of the realm "Site"

    Scenario: The right credentials open the document
        When the visitor opens "/members" with the basic auth username "max" and the password "secret"
        Then the visitor sees the document "/members" as "max"

    Scenario Outline: Wrong credentials are challenged again
        When the visitor opens "/members" with the basic auth username "<username>" and the password "<password>"
        Then the visitor is asked for basic auth credentials of the realm "Site"

        Examples:
            | username | password |
            | max      | wrong    |
            | moritz   | secret   |
            | Max      | secret   |
            | max      | Secret   |
            | max      |          |
            |          |          |

    Scenario: A password is compared as it is stored, with spaces and special characters
        Given there is a page "/special"
        And the document "/special" is protected with the username "max mustermann" and the password "pässwört: 1 & 2 "
        When the visitor opens "/special" with the basic auth username "max mustermann" and the password "pässwört: 1 & 2"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When the visitor opens "/special" with the basic auth username "max mustermann" and the password "pässwört: 1 & 2 "
        Then the visitor sees the document "/special" as "max mustermann"

    Scenario: The credentials of another protected document do not open the document
        Given there is a page "/board"
        And the document "/board" is protected with the username "anna" and the password "board"
        When the visitor opens "/members" with the basic auth username "anna" and the password "board"
        Then the visitor is asked for basic auth credentials of the realm "Site"

    Scenario: Basic auth credentials do not matter on a public document
        Given there is a page "/open"
        When the visitor opens "/open" with the basic auth username "max" and the password "wrong"
        Then the visitor sees the document "/open"

    Scenario: The login is kept in the session for documents with the same credentials
        Given there is a page "/members/news"
        And there is a page "/partners"
        And the document "/partners" is protected with the username "max" and the password "secret"
        When the visitor opens "/members" with the basic auth username "max" and the password "secret"
        And the visitor opens "/members/news"
        Then the visitor sees the document "/members/news" as "max"
        When the visitor opens "/partners"
        Then the visitor sees the document "/partners" as "max"

    Scenario: A document in mode "form" below a document in mode "basic" shows the login form
        Given there is a page "/members/area"
        And the document "/members/area" has the select property "password_mode" with the value "form"
        When a visitor opens "/members/area"
        Then the visitor sees the login form without an error
        When a visitor opens "/members"
        Then the visitor is asked for basic auth credentials of the realm "Site"

    Scenario Outline: A login mode the bundle does not know falls back to the configured mode
        Given the document "/members" has the text property "password_mode" with the value "<mode>"
        When a visitor opens "/members"
        Then the visitor is asked for basic auth credentials of the realm "Site"

        Examples:
            | mode   |
            |        |
            | digest |
            | Form   |
