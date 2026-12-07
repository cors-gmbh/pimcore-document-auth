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

use CORS\Bundle\DocumentAuthBundle\DependencyInjection\CORSDocumentAuthExtension;
use CORS\Bundle\DocumentAuthBundle\Security\DocumentAuthenticator;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The `cors_document_auth` configuration of a scenario. The test app has one configuration (none at all: the bundle's
 * defaults, as after the installation the README describes); a scenario that needs another one sets it here, and the
 * authenticator of the `document_auth` firewall is then the one the bundle builds for that configuration
 * ({@see \CORS\Bundle\DocumentAuthBundle\Tests\Behat\Security\ScenarioDocumentAuthenticator}).
 *
 * The configuration goes through the bundle's own code: its extension (Configuration tree, defaults, validation) and
 * the authenticator as the bundle's services.yaml wires it, with the services of the app. Only the source of the
 * configuration differs from the container of the app. The configuration lives as long as the container: FriendsOfBehat
 * boots the kernel anew for every scenario, and the requests of a scenario run in the Behat process.
 */
final class AuthConfiguration
{
    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $configs = null;

    private ?DocumentAuthenticator $authenticator = null;

    /**
     * @param ContainerInterface $services the services of the app the bundle's wiring refers to, by service id
     */
    public function __construct(
        private ContainerInterface $services,
    ) {
    }

    /**
     * Processes the configuration files (each the content under `cors_document_auth:`) with the bundle's extension.
     * Throws what the extension throws for an invalid configuration.
     *
     * @param list<array<string, mixed>> $configs
     */
    public function load(array $configs): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new CORSDocumentAuthExtension())->load($configs, $container);

        return $container;
    }

    /**
     * @param list<array<string, mixed>> $configs
     */
    public function useForScenario(array $configs): void
    {
        $this->authenticator = $this->buildAuthenticator($this->load($configs));
        $this->configs = $configs;
    }

    public function hasScenarioConfiguration(): bool
    {
        return null !== $this->configs;
    }

    public function getAuthenticator(): ?DocumentAuthenticator
    {
        return $this->authenticator;
    }

    private function buildAuthenticator(ContainerBuilder $container): DocumentAuthenticator
    {
        $definition = $container->getDefinition(DocumentAuthenticator::class);
        $arguments = [];

        foreach ($definition->getArguments() as $argument) {
            if ($argument instanceof Reference) {
                $id = (string) $argument;
                $arguments[] = $this->services->has($id) ? $this->services->get($id) : null;

                continue;
            }

            $arguments[] = $container->getParameterBag()->resolveValue($argument);
        }

        /** @psalm-suppress MixedArgument */
        return new DocumentAuthenticator(...$arguments);
    }
}
