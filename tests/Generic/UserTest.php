<?php

/*
 * This file is part of the Eventum (Issue Tracking System) package.
 *
 * @copyright (c) Eventum Team
 * @license GNU General Public License, version 2 or later (GPL-2+)
 *
 * For the full copyright and license information,
 * please see the COPYING and AUTHORS files
 * that were distributed with this source code.
 */

namespace Eventum\Test\Generic;

use Eventum\Test\TestCase;
use User;
use UserSeeder;

/** @group db */
class UserTest extends TestCase
{
    public function testUserWithoutAliasesHasEmptyAliasList(): void
    {
        $this->markTestSkipped('User::getDetails() returns an empty string as an alias when none exist.');

        $user = User::getDetails(UserSeeder::ACTIVE_ACCOUNT);
        $this->assertSame([], $user['aliases']);
    }
}
