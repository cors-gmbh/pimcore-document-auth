@domain @document_auth_pimcore_users
Feature: Pimcore users in edit mode and preview
    Pimcore Studio opens documents in edit mode and preview with request parameters such as "pimcore_editmode" or
    "pimcore_preview". A Pimcore user who is logged in to Pimcore Studio in the same browser gets these requests without
    the document login. The parameters alone open nothing: anyone can add them to a URL.

    Background:
        Given there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"
        And the document "/members" has the select property "password_mode" with the value "form"
        And there is a Pimcore Studio user "behat-editor"

    Scenario: The preview of a Pimcore user logged in to Studio is not protected
        When the visitor logs in to Pimcore Studio as "behat-editor"
        And the visitor opens "/members?pimcore_preview=true"
        Then the visitor sees the document "/members"

    Scenario: The Studio login alone does not open the document
        When the visitor logs in to Pimcore Studio as "behat-editor"
        And the visitor opens "/members"
        Then the visitor sees the login form without an error

    Scenario Outline: A Studio parameter without a Studio login does not open the document
        When a visitor opens "/members?<parameter>=true"
        Then the visitor sees the login form without an error

        Examples:
            | parameter              |
            | pimcore_editmode       |
            | pimcore_preview        |
            | pimcore_admin          |
            | pimcore_object_preview |
            | pimcore_version        |

    Scenario Outline: Every Studio parameter opens the document for a Pimcore user logged in to Studio
        When the visitor logs in to Pimcore Studio as "behat-editor"
        And the visitor opens "/members?<parameter>=true"
        Then the visitor sees the document "/members"

        Examples:
            | parameter              |
            | pimcore_preview        |
            | pimcore_admin          |
            | pimcore_object_preview |

    Scenario: The edit mode of an administrator logged in to Studio is not protected
        Given the Pimcore Studio user "behat-editor" is an administrator
        When the visitor logs in to Pimcore Studio as "behat-editor"
        And the visitor opens "/members?pimcore_editmode=true"
        Then the response status is 200

    # Pimcore itself only shows an unpublished document to a user who may view it, an administrator here.
    Scenario: An unpublished protected document can be previewed by a Pimcore user
        Given the document "/members" is unpublished
        And the Pimcore Studio user "behat-editor" is an administrator
        When the visitor logs in to Pimcore Studio as "behat-editor"
        And the visitor opens "/members?pimcore_preview=true"
        Then the visitor sees the document "/members"

    Scenario: The preview in basic mode needs no basic auth either
        Given the document "/members" has the select property "password_mode" with the value "basic"
        When the visitor logs in to Pimcore Studio as "behat-editor"
        And the visitor opens "/members?pimcore_preview=true"
        Then the visitor sees the document "/members"

    Scenario: The preview of a Pimcore user who was deactivated after the login is protected
        When the visitor logs in to Pimcore Studio as "behat-editor"
        And the Pimcore user "behat-editor" is deactivated
        And the visitor opens "/members?pimcore_preview=true"
        Then the visitor sees the login form without an error
