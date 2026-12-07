@domain @document_auth_configuration
Feature: Configuration of the bundle
    A project configures the bundle under "cors_document_auth" (docs/01-configuration.md); every option is optional. The
    configuration is processed by the bundle's extension. The scenarios that run the website with a configuration of
    their own replace only the source of the configuration: the authenticator of the firewall is the one the bundle
    builds for it (tests/Behat/Service/AuthConfiguration.php).

    Scenario: Without a configuration the bundle uses HTTP basic auth with the realm "Site"
        When a project configures the document auth with:
            """
            cors_document_auth: ~
            """
        Then the bundle runs with these settings:
            | mode                 | basic                             |
            | realm                | Site                              |
            | form.template        | @CORSDocumentAuth/login.html.twig |
            | form.csrf_protection | true                              |

    Scenario: Every option can be set
        When a project configures the document auth with:
            """
            cors_document_auth:
                mode: form
                realm: Staging
                form:
                    template: document-auth/customer.html.twig
                    csrf_protection: false
            """
        Then the bundle runs with these settings:
            | mode                 | form                              |
            | realm                | Staging                           |
            | form.template        | document-auth/customer.html.twig  |
            | form.csrf_protection | false                             |

    Scenario: An unknown login mode is rejected
        When a project configures the document auth with:
            """
            cors_document_auth:
                mode: digest
            """
        Then the configuration is rejected with the message:
            """
            The value "digest" is not allowed for path "cors_document_auth.mode". Permissible values: "basic", "form".
            """

    Scenario: CSRF protection is a boolean
        When a project configures the document auth with:
            """
            cors_document_auth:
                form:
                    csrf_protection: sometimes
            """
        Then the configuration is rejected with the message:
            """
            Invalid type for path "cors_document_auth.form.csrf_protection". Expected "bool", but got "string".
            Hint: Requires framework.csrf_protection to be enabled
            """

    Scenario: An unknown option is rejected
        When a project configures the document auth with:
            """
            cors_document_auth:
                http_basic: true
            """
        Then the configuration is rejected with the message:
            """
            Unrecognized option "http_basic" under "cors_document_auth". Available options are "form", "mode", "realm".
            """

    Scenario: The form mode of the project shows the login form, a document can switch back to basic auth
        Given the project configures the document auth with:
            """
            cors_document_auth:
                mode: form
            """
        And there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"
        And there is a page "/basic"
        And the document "/basic" is protected with the username "anna" and the password "board"
        And the document "/basic" has the select property "password_mode" with the value "basic"
        When a visitor opens "/members"
        Then the visitor sees the login form without an error
        When the visitor logs in on "/members" with the username "max" and the password "secret"
        Then the visitor is redirected to "http://localhost/members" with the status 303
        When a visitor opens "/basic"
        Then the visitor is asked for basic auth credentials of the realm "Site"

    Scenario: The realm of the project is sent with the basic auth challenge
        Given the project configures the document auth with:
            """
            cors_document_auth:
                realm: Staging preview
            """
        And there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"
        When a visitor opens "/members"
        Then the visitor is asked for basic auth credentials of the realm "Staging preview"

    Scenario: Without CSRF protection the login form has no token and logs in without one
        Given the project configures the document auth with:
            """
            cors_document_auth:
                mode: form
                form:
                    csrf_protection: false
            """
        And there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"
        When a visitor opens "/members"
        Then the visitor sees the login form without an error
        And the login form has no CSRF token
        When the visitor submits the login form of "/members" with the username "max" and the password "secret" without a CSRF token
        Then the visitor is redirected to "http://localhost/members" with the status 303

    Scenario: The login template of the project is used unless a document sets its own
        Given the project configures the document auth with:
            """
            cors_document_auth:
                mode: form
                form:
                    template: document-auth/customer.html.twig
            """
        And there is a page "/members"
        And the document "/members" is protected with the username "max" and the password "secret"
        And there is a page "/own"
        And the document "/own" is protected with the username "max" and the password "secret"
        And the document "/own" has the text property "password_template" with the value "@DocumentAuthBehat/own_login.html.twig"
        When a visitor opens "/members"
        Then the login page contains the text "CUSTOMER"
        When a visitor opens "/own"
        Then the login page contains the text "document: /own"

    Scenario: The bundle predefines its document properties for editors
        Then Pimcore offers these predefined properties for documents:
            | name                          | key               | type   | default | options    | element type | inheritable |
            | Document Auth: enabled        | password_enabled  | bool   | 1       |            | document     | yes         |
            | Document Auth: username       | password_username | text   |         |            | document     | yes         |
            | Document Auth: password       | password_password | text   |         |            | document     | yes         |
            | Document Auth: login mode     | password_mode     | select |         | basic,form | document     | yes         |
            | Document Auth: login template | password_template | text   |         |            | document     | yes         |

    Scenario: The properties tab of a document in Pimcore Studio offers the predefined properties
        Given there is a Pimcore Studio user "behat-editor"
        And the Pimcore Studio user "behat-editor" is an administrator
        When the visitor logs in to Pimcore Studio as "behat-editor"
        Then Pimcore Studio offers the predefined properties "Document Auth: enabled, Document Auth: username, Document Auth: password, Document Auth: login mode, Document Auth: login template" for documents
