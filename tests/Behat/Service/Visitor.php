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

namespace CORS\Bundle\DocumentAuthBundle\Tests\Behat\Service;

use Pimcore\Model\DataObject;
use Pimcore\Model\Document;
use Pimcore\Model\Site;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelBrowser;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * A visitor of the website with a browser of its own: cookies (and with them the session) are kept from one request to
 * the next, redirects are not followed. The requests go through the HTTP kernel of the test app in the Behat process
 * (routing, the firewalls of config/packages/security.yaml, the authenticator, session, controller and the rendered
 * document or login page), as a web server would hand them over; no web server, no real browser.
 */
final class Visitor
{
    private HttpKernelBrowser $browser;

    public function __construct(
        KernelInterface $kernel,
    ) {
        $this->browser = new HttpKernelBrowser($kernel, [], null, new CookieJar());
        $this->browser->followRedirects(false);
    }

    /**
     * @param array<string, string> $parameters
     * @param array<string, string> $server
     */
    public function request(
        string $method,
        string $uri,
        array $parameters = [],
        array $server = [],
        ?string $content = null,
    ): Response {
        // Pimcore's context listener switches global flags of the models for a frontend request; the steps after the
        // request need the old ones.
        $hideUnpublishedDocuments = Document::doHideUnpublished();
        $hideUnpublishedObjects = DataObject::getHideUnpublished();
        $inheritedValues = DataObject::getGetInheritedValues();

        try {
            $this->browser->request($method, $this->absolute($uri), $parameters, [], $server, $content);
        } finally {
            self::forgetCurrentSite();
            Document::setHideUnpublished($hideUnpublishedDocuments);
            DataObject::setHideUnpublished($hideUnpublishedObjects);
            DataObject::setGetInheritedValues($inheritedValues);
        }

        return $this->getResponse();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function postJson(string $uri, array $data): Response
    {
        return $this->request(
            'POST',
            $uri,
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            json_encode($data, \JSON_THROW_ON_ERROR),
        );
    }

    public function getResponse(): Response
    {
        /** @var Response $response */
        $response = $this->browser->getResponse();

        return $response;
    }

    public function getRequest(): Request
    {
        /** @var Request $request */
        $request = $this->browser->getRequest();

        return $request;
    }

    public function getCrawler(): Crawler
    {
        return $this->browser->getCrawler();
    }

    public function getCookieJar(): CookieJar
    {
        return $this->browser->getCookieJar();
    }

    /**
     * A path without host goes to "localhost", the host of no site.
     */
    private function absolute(string $uri): string
    {
        return str_starts_with($uri, 'http') ? $uri : 'http://localhost' . $uri;
    }

    /**
     * Pimcore keeps the site of a request in a static property that nothing resets (a PHP-FPM process serves one
     * request); the Behat process serves many, and a request on a host without a site must not see the site of the
     * request before.
     */
    public static function forgetCurrentSite(): void
    {
        (static function (): void {
            /** @psalm-suppress InaccessibleProperty */
            Site::$currentSite = null;
        })->bindTo(null, Site::class)();
    }
}
