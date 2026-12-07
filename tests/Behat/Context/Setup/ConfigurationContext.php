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

namespace CORS\Bundle\DocumentAuthBundle\Tests\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Step\Given;
use CORS\Bundle\DocumentAuthBundle\Tests\Behat\Service\AuthConfiguration;
use Symfony\Component\Yaml\Yaml;

final class ConfigurationContext implements Context
{
    public function __construct(
        private AuthConfiguration $configuration,
    ) {
    }

    /**
     * The YAML is what a project writes into config/packages/cors_document_auth.yaml, including the root key.
     */
    #[Given('/^the project configures the document auth with:$/')]
    public function theProjectConfiguresTheDocumentAuthWith(PyStringNode $yaml): void
    {
        $this->configuration->useForScenario([self::parse($yaml)]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function parse(PyStringNode $yaml): array
    {
        $parsed = Yaml::parse($yaml->getRaw());

        if (!is_array($parsed) || !array_key_exists('cors_document_auth', $parsed)) {
            throw new \InvalidArgumentException('The configuration has to start with "cors_document_auth:".');
        }

        /** @var array<string, mixed> $config */
        $config = $parsed['cors_document_auth'] ?? [];

        return $config;
    }
}
