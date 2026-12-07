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
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CORS\Bundle\DocumentAuthBundle\Tests\Behat\Context\Setup\ConfigurationContext as ConfigurationSetupContext;
use CORS\Bundle\DocumentAuthBundle\Tests\Behat\Service\AuthConfiguration;
use CORS\Bundle\DocumentAuthBundle\Tests\Behat\Service\Visitor;
use Pimcore\Model\Property\Predefined;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Webmozart\Assert\Assert;

/**
 * The `cors_document_auth` configuration as the bundle's extension processes it, and what the bundle adds to the
 * configuration of the app (the predefined document properties editors pick in Pimcore Studio).
 */
final class ConfigurationContext implements Context
{
    private ?ContainerBuilder $container = null;

    private ?\Throwable $exception = null;

    public function __construct(
        private AuthConfiguration $configuration,
        private Visitor $visitor,
    ) {
    }

    #[When('/^a project configures the document auth with:$/')]
    public function aProjectConfiguresTheDocumentAuthWith(PyStringNode $yaml): void
    {
        $this->container = null;
        $this->exception = null;

        try {
            $this->container = $this->configuration->load([ConfigurationSetupContext::parse($yaml)]);
        } catch (\Throwable $exception) {
            $this->exception = $exception;
        }
    }

    #[Then('/^the configuration is rejected with the message:$/')]
    public function theConfigurationIsRejectedWithTheMessage(PyStringNode $message): void
    {
        Assert::notNull($this->exception, 'The configuration was accepted.');
        Assert::same($this->exception->getMessage(), $message->getRaw());
    }

    #[Then('/^the bundle runs with these settings:$/')]
    public function theBundleRunsWithTheseSettings(TableNode $table): void
    {
        if (null !== $this->exception) {
            throw new \RuntimeException('The configuration was rejected: ' . $this->exception->getMessage(), 0, $this->exception);
        }

        Assert::notNull($this->container, 'No configuration was loaded.');

        $actual = [];
        foreach (array_keys($table->getRowsHash()) as $setting) {
            $value = $this->container->getParameter('cors_document_auth.' . $setting);
            $actual[$setting] = is_bool($value) ? ($value ? 'true' : 'false') : (string) (is_scalar($value) ? $value : '');
        }

        Assert::same($actual, $table->getRowsHash());
    }

    /**
     * The predefined properties of the app (the bundle prepends them to Pimcore's configuration), as Pimcore's model
     * hands them out.
     */
    #[Then('/^Pimcore offers these predefined properties for documents:$/')]
    public function pimcoreOffersThesePredefinedPropertiesForDocuments(TableNode $table): void
    {
        $actual = [];

        foreach ($table->getHash() as $row) {
            $property = Predefined::getByKey($row['key']);
            Assert::notNull($property, sprintf('There is no predefined property "%s".', $row['key']));

            $actual[] = [
                'name' => (string) $property->getName(),
                'key' => (string) $property->getKey(),
                'type' => (string) $property->getType(),
                'default' => (string) $property->getData(),
                'options' => (string) $property->getConfig(),
                'element type' => $property->getCtype(),
                'inheritable' => $property->getInheritable() ? 'yes' : 'no',
            ];
        }

        Assert::same($actual, $table->getHash());
    }

    /**
     * The predefined properties the properties tab of a document in Pimcore Studio offers, as Studio's API hands them
     * to the logged in user.
     */
    #[Then('/^Pimcore Studio offers the predefined properties "([^"]+)" for documents$/')]
    public function pimcoreStudioOffersThePredefinedPropertiesForDocuments(string $names): void
    {
        $response = $this->visitor->request('GET', '/pimcore-studio/api/properties?elementType=document', [], ['HTTP_ACCEPT' => 'application/json']);

        Assert::same($response->getStatusCode(), 200, sprintf('Studio answered %d: %s', $response->getStatusCode(), mb_substr((string) $response->getContent(), 0, 500)));

        /** @var array{items: list<array{name: string}>} $data */
        $data = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $offered = array_column($data['items'], 'name');

        foreach (array_map('trim', explode(',', $names)) as $name) {
            Assert::inArray($name, $offered, sprintf('Studio does not offer "%s"; it offers: %s', $name, implode(', ', $offered)));
        }
    }
}
