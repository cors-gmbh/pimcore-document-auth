<?php

declare(strict_types=1);

/*
 * CORS GmbH
 *
 * This source file is available under the MIT license
 *
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CORS GmbH (https://www.cors.gmbh)
 * @license    https://opensource.org/license/mit MIT
 */

namespace CORS\Bundle\DocumentAuthBundle\Tests\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Context\Setup\StudioUserContext;
use CORS\Bundle\DocumentAuthBundle\Tests\Behat\Service\Visitor;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;
use Webmozart\Assert\Assert;

/**
 * A visitor of the website ({@see Visitor}): what it requests, how it logs in, and what it gets.
 *
 * A protected document answers either with the document (the page template of the test app, dev/Controller, renders
 * the path of the document as heading and the username of a document login in a <strong>), with the basic auth
 * challenge or with the login form of the bundle.
 */
final class VisitorContext implements Context
{
    public function __construct(
        private Visitor $visitor,
    ) {
    }

    #[When('/^a visitor opens "([^"]+)"$/')]
    #[When('/^the visitor opens "([^"]+)"(?: again)?$/')]
    public function theVisitorOpens(string $uri): void
    {
        $this->visitor->request('GET', $uri);
    }

    #[When('/^the visitor opens "([^"]+)" with the basic auth username "([^"]*)" and the password "([^"]*)"$/')]
    public function theVisitorOpensWithBasicAuth(string $uri, string $username, string $password): void
    {
        $this->visitor->request('GET', $uri, [], ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => $password]);
    }

    /**
     * Opens the page and submits its login form as a browser does: the hidden fields of the form (the form marker and
     * the CSRF token) are sent as rendered.
     */
    #[When('/^the visitor logs in on "([^"]+)" with the username "([^"]*)" and the password "([^"]*)"$/')]
    public function theVisitorLogsIn(string $uri, string $username, string $password): void
    {
        $this->theVisitorOpens($uri);
        $this->submitLoginForm(['_username' => $username, '_password' => $password]);
    }

    /**
     * As the login above, behind a load balancer with an HTTP basic auth of its own: every request carries its
     * credentials in the Authorization header.
     */
    #[When('/^the visitor logs in on "([^"]+)" with the username "([^"]*)" and the password "([^"]*)" behind a load balancer that requires the basic auth username "([^"]*)" and the password "([^"]*)"$/')]
    public function theVisitorLogsInBehindALoadBalancer(
        string $uri,
        string $username,
        string $password,
        string $loadBalancerUsername,
        string $loadBalancerPassword,
    ): void {
        $server = ['PHP_AUTH_USER' => $loadBalancerUsername, 'PHP_AUTH_PW' => $loadBalancerPassword];

        $this->visitor->request('GET', $uri, [], $server);
        $this->submitLoginForm(['_username' => $username, '_password' => $password], $server);
    }

    #[When('/^the visitor opens "([^"]+)" behind a load balancer that requires the basic auth username "([^"]*)" and the password "([^"]*)"$/')]
    public function theVisitorOpensBehindALoadBalancer(string $uri, string $username, string $password): void
    {
        $this->theVisitorOpensWithBasicAuth($uri, $username, $password);
    }

    #[When('/^the visitor submits the login form of "([^"]+)" with the username "([^"]*)" and the password "([^"]*)" (without a CSRF token|with the CSRF token "[^"]*"|without the form marker)$/')]
    public function theVisitorSubmitsTheLoginFormWith(string $uri, string $username, string $password, string $variant): void
    {
        $this->theVisitorOpens($uri);

        $fields = ['_username' => $username, '_password' => $password];
        $form = $this->loginFormFields();

        if ('without the form marker' === $variant) {
            unset($form['_document_auth']);
        } elseif ('without a CSRF token' === $variant) {
            unset($form['_csrf_token']);
        } else {
            $form['_csrf_token'] = (string) preg_replace('/^with the CSRF token "([^"]*)"$/', '$1', $variant);
        }

        $this->visitor->request('POST', $this->visitor->getRequest()->getUri(), $fields + $form);
    }

    /**
     * The login of a Pimcore user in Pimcore Studio, in the same browser. The user comes from the testing kit's step
     * "there is a Pimcore Studio user".
     */
    #[When('/^the visitor logs in to Pimcore Studio as "([^"]+)"$/')]
    public function theVisitorLogsInToPimcoreStudio(string $username): void
    {
        $response = $this->visitor->postJson('/pimcore-studio/api/login', [
            'username' => $username,
            'password' => StudioUserContext::PASSWORD,
        ]);

        Assert::same($response->getStatusCode(), 200, sprintf('The Studio login answered %d: %s', $response->getStatusCode(), mb_substr((string) $response->getContent(), 0, 500)));
    }

    #[When('/^the visitor loses the session cookie$/')]
    public function theVisitorLosesTheSessionCookie(): void
    {
        Assert::notEmpty($this->visitor->getCookieJar()->all(), 'The visitor has no cookie.');
        $this->visitor->getCookieJar()->clear();
    }

    #[When('/^the visitor follows the redirect$/')]
    public function theVisitorFollowsTheRedirect(): void
    {
        $location = $this->response()->headers->get('Location');
        Assert::notNull($location, 'The response is no redirect.');

        $this->visitor->request('GET', $location);
    }

    #[Then('/^the visitor sees the document "([^"]+)"$/')]
    public function theVisitorSeesTheDocument(string $path): void
    {
        $this->assertStatus(200);
        Assert::same(trim($this->crawler()->filter('h1')->text()), $path);
    }

    #[Then('/^the visitor sees the document "([^"]+)" as "([^"]+)"$/')]
    public function theVisitorSeesTheDocumentAs(string $path, string $username): void
    {
        $this->theVisitorSeesTheDocument($path);
        Assert::same(trim($this->crawler()->filter('strong')->text()), $username, 'The page shows the login "%s", expected "%s".');
    }

    #[Then('/^the visitor is asked for basic auth credentials of the realm "([^"]*)"$/')]
    public function theVisitorIsAskedForBasicAuthCredentials(string $realm): void
    {
        $this->assertStatus(401);
        Assert::same($this->response()->headers->get('WWW-Authenticate'), sprintf('Basic realm="%s"', $realm));
        Assert::same((string) $this->response()->getContent(), '', 'The challenge has a body: %s');
    }

    #[Then('/^the visitor sees the login form$/')]
    public function theVisitorSeesTheLoginForm(): void
    {
        $this->assertStatus(401);
        Assert::false($this->response()->headers->has('WWW-Authenticate'), 'The login form comes with a basic auth challenge.');
        Assert::count($this->crawler()->filter('form input[name="_document_auth"]'), 1, 'The page has no login form.');
        Assert::count($this->crawler()->filter('form input[name="_username"]'), 1);
        Assert::count($this->crawler()->filter('form input[name="_password"]'), 1);
    }

    #[Then('/^the visitor sees the login form without an error$/')]
    public function theVisitorSeesTheLoginFormWithoutAnError(): void
    {
        $this->theVisitorSeesTheLoginForm();
        Assert::count($this->crawler()->filter('[role="alert"]'), 0, 'The login form shows an error.');
    }

    #[Then('/^the visitor sees the login form with the error "([^"]+)"$/')]
    public function theVisitorSeesTheLoginFormWithTheError(string $error): void
    {
        $this->theVisitorSeesTheLoginForm();
        Assert::count($this->crawler()->filter('[role="alert"]'), 1, 'The login form shows no error.');
        Assert::same(trim($this->crawler()->filter('[role="alert"]')->text()), $error);
    }

    #[Then('/^the username field of the login form contains "([^"]*)"$/')]
    public function theUsernameFieldContains(string $username): void
    {
        Assert::same((string) $this->crawler()->filter('form input[name="_username"]')->attr('value'), $username);
    }

    #[Then('/^the login form posts to "([^"]+)"$/')]
    public function theLoginFormPostsTo(string $action): void
    {
        $form = $this->crawler()->filter('form');
        Assert::same(strtolower((string) $form->attr('method')), 'post');
        Assert::same($form->attr('action'), $action);
    }

    #[Then('/^the login form has a CSRF token$/')]
    public function theLoginFormHasACsrfToken(): void
    {
        Assert::stringNotEmpty((string) $this->crawler()->filter('form input[name="_csrf_token"]')->attr('value'));
    }

    #[Then('/^the login form has no CSRF token$/')]
    public function theLoginFormHasNoCsrfToken(): void
    {
        Assert::count($this->crawler()->filter('form input[name="_csrf_token"]'), 0);
    }

    #[Then('/^the login page reads:$/')]
    public function theLoginPageReads(TableNode $table): void
    {
        $selectors = [
            'title' => 'title',
            'heading' => 'h1',
            'username label' => 'label[for="document-auth-username"]',
            'password label' => 'label[for="document-auth-password"]',
            'submit button' => 'button[type="submit"]',
        ];

        $actual = [];
        foreach (array_keys($table->getRowsHash()) as $element) {
            Assert::keyExists($selectors, $element);
            $actual[$element] = trim($this->crawler()->filter($selectors[$element])->text());
        }

        Assert::same($actual, $table->getRowsHash());
    }

    #[Then('/^the login page has the language "([^"]+)"$/')]
    public function theLoginPageHasTheLanguage(string $language): void
    {
        Assert::same($this->crawler()->filter('html')->attr('lang'), $language);
    }

    #[Then('/^the login page contains the text "([^"]+)"$/')]
    public function theLoginPageContainsTheText(string $text): void
    {
        Assert::contains((string) $this->response()->getContent(), $text);
    }

    #[Then('/^the visitor is redirected to "([^"]+)" with the status (\d{3})$/')]
    public function theVisitorIsRedirectedTo(string $location, int $status): void
    {
        $this->assertStatus($status);
        Assert::same($this->response()->headers->get('Location'), $location);
    }

    #[Then('/^the response status is (\d{3})$/')]
    public function theResponseStatusIs(int $status): void
    {
        $this->assertStatus($status);
    }

    /**
     * Neither a shared cache nor the browser may store the response: Cache-Control has "no-store" and "private" (next to
     * what Symfony adds for a response that uses the session).
     */
    #[Then('/^the response may not be stored by any cache$/')]
    public function theResponseMayNotBeStoredByAnyCache(): void
    {
        $cacheControl = (string) $this->response()->headers->get('Cache-Control');

        Assert::true(
            $this->response()->headers->hasCacheControlDirective('no-store') && $this->response()->headers->hasCacheControlDirective('private'),
            sprintf('The response has the Cache-Control header "%s".', $cacheControl),
        );
    }

    #[Then('/^the response has the header "([^"]+)" with the value "([^"]*)"$/')]
    public function theResponseHasTheHeader(string $name, string $value): void
    {
        Assert::same($this->response()->headers->get($name), $value);
    }

    #[Then('/^the response has no header "([^"]+)"$/')]
    public function theResponseHasNoHeader(string $name): void
    {
        Assert::false($this->response()->headers->has($name), sprintf('The response has the header "%s".', $name));
    }

    /**
     * @param array<string, string> $server
     * @param array<string, string> $credentials
     */
    private function submitLoginForm(array $credentials, array $server = []): void
    {
        $this->visitor->request('POST', $this->visitor->getRequest()->getUri(), $credentials + $this->loginFormFields(), $server);
    }

    /**
     * The hidden fields of the login form as rendered.
     *
     * @return array<string, string>
     */
    private function loginFormFields(): array
    {
        $fields = [];

        $this->crawler()->filter('form input[type="hidden"]')->each(static function (Crawler $input) use (&$fields): void {
            $fields[(string) $input->attr('name')] = (string) $input->attr('value');
        });

        Assert::keyExists($fields, '_document_auth', 'The page has no login form.');

        return $fields;
    }

    private function assertStatus(int $status): void
    {
        Assert::same(
            $this->response()->getStatusCode(),
            $status,
            // the message is a format string of Assert::same(), the content of a login page has "%" in its CSS
            sprintf("The response status is %%s, expected %%s. Response:\n%s", str_replace('%', '%%', mb_substr((string) $this->response()->getContent(), 0, 1500))),
        );
    }

    private function response(): Response
    {
        return $this->visitor->getResponse();
    }

    private function crawler(): Crawler
    {
        return $this->visitor->getCrawler();
    }
}
