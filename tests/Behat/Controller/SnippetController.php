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

namespace CORS\Bundle\DocumentAuthBundle\Tests\Behat\Controller;

use Pimcore\Controller\FrontendController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Test environment only: renders the snippets of the scenarios. The page controller of the dev harness
 * (dev/Controller/DefaultController.php) renders a page template that reads the title of a page, which a snippet does
 * not have.
 */
final class SnippetController extends FrontendController
{
    public function defaultAction(): Response
    {
        return $this->render('@DocumentAuthBehat/snippet.html.twig');
    }
}
