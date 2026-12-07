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

namespace CORS\Bundle\DocumentAuthBundle\Tests\Behat\Security;

use CORS\Bundle\DocumentAuthBundle\Security\DocumentAuthenticator;
use CORS\Bundle\DocumentAuthBundle\Tests\Behat\Service\AuthConfiguration;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Test environment only: decorates the bundle's DocumentAuthenticator. Without a scenario configuration
 * ({@see AuthConfiguration}) every call goes to the authenticator of the app's container; with one, to the
 * authenticator the bundle builds for that configuration.
 */
final class ScenarioDocumentAuthenticator implements AuthenticatorInterface, AuthenticationEntryPointInterface
{
    public function __construct(
        private DocumentAuthenticator $inner,
        private AuthConfiguration $configuration,
    ) {
    }

    #[\Override]
    public function supports(Request $request): ?bool
    {
        return $this->authenticator()->supports($request);
    }

    #[\Override]
    public function authenticate(Request $request): Passport
    {
        return $this->authenticator()->authenticate($request);
    }

    #[\Override]
    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        return $this->authenticator()->createToken($passport, $firewallName);
    }

    #[\Override]
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return $this->authenticator()->onAuthenticationSuccess($request, $token, $firewallName);
    }

    #[\Override]
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return $this->authenticator()->onAuthenticationFailure($request, $exception);
    }

    #[\Override]
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $this->authenticator()->start($request, $authException);
    }

    private function authenticator(): DocumentAuthenticator
    {
        return $this->configuration->getAuthenticator() ?? $this->inner;
    }
}
