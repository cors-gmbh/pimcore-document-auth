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

namespace CORS\Bundle\DocumentAuthBundle\Tests\Behat\Context\Hook;

use Behat\Behat\Context\Context;
use Behat\Hook\BeforeScenario;
use CORS\Bundle\DocumentAuthBundle\Tests\Behat\Service\Visitor;
use Pimcore\Model\User;

/**
 * Documents and sites of earlier scenarios are purged by the testing kit's hooks, the configuration of a scenario and
 * the browser of the visitor live in services of the container, which FriendsOfBehat builds anew for every scenario.
 * What is left: the Pimcore users the scenarios create (all named "behat-…") and the site of the last request.
 */
final class DocumentAuthContext implements Context
{
    #[BeforeScenario]
    public function deletePimcoreUsers(): void
    {
        $users = new User\Listing();
        $users->setCondition('`name` LIKE ?', ['behat-%']);

        foreach ($users->load() as $user) {
            $user->delete();
        }
    }

    #[BeforeScenario]
    public function forgetCurrentSite(): void
    {
        Visitor::forgetCurrentSite();
    }
}
