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
use Pimcore\Model\User;

/**
 * Completes the testing kit's Pimcore Studio user steps (CoreShop\Bundle\TestBundle\Context\Setup\StudioUserContext).
 */
final class PimcoreUserContext implements Context
{
    #[Given('/^the Pimcore user "([^"]+)" is deactivated$/')]
    public function thePimcoreUserIsDeactivated(string $name): void
    {
        $user = User::getByName($name);

        if (!$user instanceof User) {
            throw new \RuntimeException(sprintf('There is no Pimcore user "%s".', $name));
        }

        $user->setActive(false);
        $user->save();
    }
}
