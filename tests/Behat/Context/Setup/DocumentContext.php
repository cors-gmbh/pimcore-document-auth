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
use Behat\Step\Given;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use Pimcore\Model\Document;

/**
 * Documents of the website and their properties, set the way an editor sets them in the properties tab of a document
 * in Pimcore Studio: the bundle's predefined properties are inheritable, so a property an editor adds there protects
 * the children of the document as well. Missing parents of a path are created as folders.
 */
final class DocumentContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
    ) {
    }

    #[Given('/^there is an? (page|snippet|email) "([^"]+)"$/')]
    public function thereIsADocument(string $type, string $path): void
    {
        $this->create($type, $path, true);
    }

    #[Given('/^there is an unpublished (page|snippet|email) "([^"]+)"$/')]
    public function thereIsAnUnpublishedDocument(string $type, string $path): void
    {
        $this->create($type, $path, false);
    }

    #[Given('/^there is a folder "([^"]+)"$/')]
    public function thereIsAFolder(string $path): void
    {
        Document\Service::createFolderByPath($path);
    }

    #[Given('/^there is a link "([^"]+)" to the document "([^"]+)"$/')]
    public function thereIsALinkToTheDocument(string $path, string $target): void
    {
        $link = new Document\Link();
        $this->place($link, $path);
        $link->setLinktype('internal');
        $link->setInternalType('document');
        $link->setInternal((int) $this->get($target)->getId());
        $link->setPublished(true);
        $link->save();
    }

    #[Given('/^there is a hardlink "([^"]+)" to the document "([^"]+)"$/')]
    #[Given('/^there is a hardlink "([^"]+)" to the document "([^"]+)" (without the properties) of its source$/')]
    public function thereIsAHardlinkToTheDocument(string $path, string $source, ?string $ownProperties = null): void
    {
        $hardlink = new Document\Hardlink();
        $this->place($hardlink, $path);
        $hardlink->setSourceId((int) $this->get($source)->getId());
        $hardlink->setPropertiesFromSource(null === $ownProperties);
        $hardlink->setChildrenFromSource(true);
        $hardlink->setPublished(true);
        $hardlink->save();
    }

    #[Given('/^the document "([^"]+)" is protected with the username "([^"]*)" and the password "([^"]*)"$/')]
    public function theDocumentIsProtectedWith(string $path, string $username, string $password): void
    {
        $document = $this->get($path);
        $document->setProperty('password_enabled', 'bool', true, false, true);
        $document->setProperty('password_username', 'text', $username, false, true);
        $document->setProperty('password_password', 'text', $password, false, true);
        $document->save();
    }

    /**
     * Sets one property as an editor does, inheritable (as the bundle predefines them) unless the step says otherwise. A
     * checkbox ("bool") takes "true" or "false". The value is captured with its quotes: the testing kit transforms every
     * step argument that starts with "document" into a document (e.g. "document-auth/customer.html.twig").
     */
    #[Given('/^the document "([^"]+)" has the (text|bool|select) property "([^"]+)" with the value ("[^"]*")$/')]
    #[Given('/^the document "([^"]+)" has the (text|bool|select) property "([^"]+)" with the value ("[^"]*"), (not inheritable)$/')]
    public function theDocumentHasTheProperty(
        string $path,
        string $type,
        string $name,
        string $value,
        ?string $notInheritable = null,
    ): void {
        $value = substr($value, 1, -1);
        $document = $this->get($path);
        $document->setProperty($name, $type, 'bool' === $type ? 'true' === $value : $value, false, null === $notInheritable);
        $document->save();
    }

    #[Given('/^the property "([^"]+)" of the document "([^"]+)" is removed$/')]
    public function thePropertyOfTheDocumentIsRemoved(string $name, string $path): void
    {
        $document = $this->get($path);
        $document->removeProperty($name);
        $document->save();
    }

    #[Given('/^the language of the document "([^"]+)" is "([^"]+)"$/')]
    public function theLanguageOfTheDocumentIs(string $path, string $language): void
    {
        $this->theDocumentHasTheProperty($path, 'text', 'language', '"' . $language . '"');
    }

    #[Given('/^the document "([^"]+)" is unpublished$/')]
    public function theDocumentIsUnpublished(string $path): void
    {
        $document = $this->get($path);
        $document->setPublished(false);
        $document->save();
    }

    private function create(string $type, string $path, bool $published): void
    {
        $document = match ($type) {
            'page' => new Document\Page(),
            'snippet' => new Document\Snippet(),
            'email' => new Document\Email(),
        };

        $this->place($document, $path);
        $document->setPublished($published);
        $document->save();

        // for the testing kit's site steps ("the document-page is a Site")
        $this->sharedStorage->set('document', $document);
    }

    private function place(Document $document, string $path): void
    {
        $parentPath = dirname($path);
        $document->setParent(Document::getByPath($parentPath) ?? Document\Service::createFolderByPath($parentPath));
        $document->setKey(basename($path));
    }

    private function get(string $path): Document
    {
        $document = Document::getByPath($path, ['force' => true]);

        if (!$document instanceof Document) {
            throw new \RuntimeException(sprintf('There is no document "%s".', $path));
        }

        return $document;
    }
}
