@domain @document_auth_protection
Feature: Which documents are protected
    An editor protects a document by setting the bundle's properties on it in the properties tab of Pimcore Studio:
    "password_enabled" (checkbox), "password_username" and "password_password" (text). They are predefined as
    inheritable, so they protect the children of the document as well. The firewall of the bundle only matches requests
    of Pimcore documents whose properties enable the protection; everything else stays public.

    The page template of the test app shows the path of the document as the visitor sees it (on a site: below the
    site's root) and the username of a document login.

    The test app runs on the bundle's defaults (mode "basic", realm "Site"), so a protected document answers an anonymous
    visitor with the basic auth challenge.

    Background:
        Given there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"
        And there is a page "/open"

    Scenario: A document without the properties is public
        When a visitor opens "/open"
        Then the visitor sees the document "/open"

    Scenario: A protected document asks an anonymous visitor to log in
        When a visitor opens "/members"
        Then the visitor is asked for basic auth credentials of the realm "Site"

    Scenario: A protected document is served after the login
        When the visitor opens "/members" with the basic auth username "max" and the password "secret"
        Then the visitor sees the document "/members" as "max"

    Scenario: The protection is inherited by the children of the document
        Given there is a page "/members/news"
        And there is a page "/members/news/2026"
        When a visitor opens "/members/news/2026"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When the visitor opens "/members/news/2026" with the basic auth username "max" and the password "secret"
        Then the visitor sees the document "/members/news/2026" as "max"

    Scenario: A protection that is not inheritable protects the document only
        Given there is a page "/internal"
        And the document "/internal" has the bool property "password_enabled" with the value "true", not inheritable
        And the document "/internal" has the text property "password_username" with the value "max"
        And the document "/internal" has the text property "password_password" with the value "secret"
        And there is a page "/internal/public"
        When a visitor opens "/internal"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When a visitor opens "/internal/public"
        Then the visitor sees the document "/internal/public"

    Scenario: A child switches the inherited protection off
        Given there is a page "/members/press"
        And the document "/members/press" has the bool property "password_enabled" with the value "false"
        And there is a page "/members/press/release"
        When a visitor opens "/members/press"
        Then the visitor sees the document "/members/press"
        When a visitor opens "/members/press/release"
        Then the visitor sees the document "/members/press/release"

    Scenario: A child protects itself with credentials of its own
        Given there is a page "/members/board"
        And the document "/members/board" is protected with the username "anna" and the password "board"
        When the visitor opens "/members/board" with the basic auth username "max" and the password "secret"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When the visitor opens "/members/board" with the basic auth username "anna" and the password "board"
        Then the visitor sees the document "/members/board" as "anna"

    Scenario: The protection of a folder protects the documents in it
        Given there is a folder "/campaign"
        And the document "/campaign" is protected with the username "max" and the password "secret"
        And there is a page "/campaign/landing"
        When a visitor opens "/campaign/landing"
        Then the visitor is asked for basic auth credentials of the realm "Site"

    Scenario: An unpublished protected document does not exist for a visitor
        Given the document "/members" is unpublished
        When a visitor opens "/members"
        Then the response status is 404
        When the visitor opens "/members" with the basic auth username "max" and the password "secret"
        Then the response status is 404

    Scenario Outline: Credentials are set but the protection is not enabled
        Given there is a page "/draft"
        And the document "/draft" has the text property "password_username" with the value "max"
        And the document "/draft" has the text property "password_password" with the value "secret"
        And the document "/draft" has the bool property "password_enabled" with the value "<enabled>"
        When a visitor opens "/draft"
        Then the response status is <status>

        Examples:
            | enabled | status |
            | false   | 200    |
            | true    | 401    |

    Scenario Outline: A protected document without a complete set of credentials stays locked
        Given there is a page "/locked"
        And the document "/locked" is protected with the username "<username>" and the password "<password>"
        When the visitor opens "/locked" with the basic auth username "<username>" and the password "<password>"
        Then the visitor is asked for basic auth credentials of the realm "Site"

        Examples:
            | username | password |
            | max      |          |
            |          | secret   |
            |          |          |

    Scenario: A protected snippet is protected when it is requested directly
        Given there is a snippet "/members-teaser"
        And the documents controller is "CORS\Bundle\DocumentAuthBundle\Tests\Behat\Controller\SnippetController::defaultAction"
        And the document "/members-teaser" is protected with the username "max" and the password "secret"
        When a visitor opens "/members-teaser"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When the visitor opens "/members-teaser" with the basic auth username "max" and the password "secret"
        Then the visitor sees the document "/members-teaser" as "max"

    Scenario: A protected link asks for the login before it redirects
        Given there is a link "/go" to the document "/open"
        And the document "/go" is protected with the username "max" and the password "secret"
        When a visitor opens "/go"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When the visitor opens "/go" with the basic auth username "max" and the password "secret"
        Then the visitor is redirected to "http://localhost/open" with the status 301

    Scenario: A link to a protected document is public, its target is not
        Given there is a link "/to-members" to the document "/members"
        When a visitor opens "/to-members"
        Then the visitor is redirected to "http://localhost/members" with the status 301
        When the visitor follows the redirect
        Then the visitor is asked for basic auth credentials of the realm "Site"

    Scenario: A hardlink that takes the properties of its source is protected like its source
        Given there is a page "/members/news"
        And there is a hardlink "/mirror" to the document "/members"
        When a visitor opens "/mirror"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When a visitor opens "/mirror/news"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When the visitor opens "/mirror/news" with the basic auth username "max" and the password "secret"
        Then the visitor sees the document "/mirror/news" as "max"

    Scenario: A hardlink without the properties of its source still protects the source
        Given there is a hardlink "/mirror" to the document "/members" without the properties of its source
        When a visitor opens "/mirror"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When the visitor opens "/mirror" with the basic auth username "max" and the password "secret"
        Then the visitor sees the document "/mirror" as "max"

    Scenario: A hardlink of its own protects an unprotected source
        Given there is a hardlink "/open-mirror" to the document "/open" without the properties of its source
        And the document "/open-mirror" is protected with the username "max" and the password "secret"
        When a visitor opens "/open-mirror"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When a visitor opens "/open"
        Then the visitor sees the document "/open"

    Scenario: A route that is no document is not protected
        When a visitor opens "/pimcore-studio/api/docs/json"
        Then the response status is 200

    Scenario: A protected site is protected on its domain
        Given there is a document-page at path "/" with key "site-a"
        And the document-page is a Site
        And the site has main-domain "a.example"
        And the document "/site-a" is protected with the username "max" and the password "secret"
        And there is a page "/site-a/news"
        When a visitor opens "http://a.example/news"
        Then the visitor is asked for basic auth credentials of the realm "Site"
        When the visitor opens "http://a.example/news" with the basic auth username "max" and the password "secret"
        Then the visitor sees the document "/news" as "max"

    Scenario: The protection of one site does not reach another site
        Given there is a document-page at path "/" with key "site-a"
        And the document-page is a Site
        And the site has main-domain "a.example"
        And the document "/site-a" is protected with the username "max" and the password "secret"
        And there is a document-page at path "/" with key "site-b"
        And the document-page is a Site
        And the site has main-domain "b.example"
        When a visitor opens "http://b.example/"
        Then the visitor sees the document "/"
        When a visitor opens "http://a.example/"
        Then the visitor is asked for basic auth credentials of the realm "Site"
