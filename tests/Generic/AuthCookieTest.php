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

use Auth;
use AuthCookie;
use Eventum\ServiceContainer;
use Eventum\Test\TestCase;
use ProjectSeeder;
use Setup;
use UserSeeder;

/**
 * @group db
 */
class AuthCookieTest extends TestCase
{
    private $cookies;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cookies = $_COOKIE;
    }

    protected function tearDown(): void
    {
        $_COOKIE = $this->cookies;
        parent::tearDown();
    }

    public function testAuthCookie(): void
    {
        $usr_id = UserSeeder::ACTIVE_ACCOUNT;
        AuthCookie::setAuthCookie($usr_id);
        $this->assertTrue(AuthCookie::hasAuthCookie());
        $this->assertEquals($usr_id, Auth::getUserID());
    }

    public function testAuthCookieRejectsTamperingAndLegacyHash(): void
    {
        AuthCookie::setAuthCookie(UserSeeder::ACTIVE_ACCOUNT, false);
        $name = Setup::getAuthCookie()['name'];
        $cookie = unserialize(base64_decode($_COOKIE[$name]), ['allowed_classes' => false]);
        $this->assertFalse($cookie['permanent']);
        $this->assertTrue(AuthCookie::hasAuthCookie());
        $this->assertSame($cookie, AuthCookie::getAuthCookie());

        foreach (['email' => 'other@example.com', 'login_time' => $cookie['login_time'] - 1, 'permanent' => true] as $field => $value) {
            $modified = $cookie;
            $modified[$field] = $value;
            $_COOKIE[$name] = base64_encode(serialize($modified));
            $this->assertFalse(AuthCookie::hasAuthCookie(), $field);
            $this->assertNull(AuthCookie::getAuthCookie());
        }

        $cookie['hash'] = md5(Auth::privateKey() . $cookie['login_time'] . $cookie['email']);
        $_COOKIE[$name] = base64_encode(serialize($cookie));
        $this->assertFalse(AuthCookie::hasAuthCookie());
    }

    public function testAuthCookieRejectsInvalidFieldsAndExpiredCookies(): void
    {
        AuthCookie::setAuthCookie(UserSeeder::ACTIVE_ACCOUNT);
        $name = Setup::getAuthCookie()['name'];
        $cookie = unserialize(base64_decode($_COOKIE[$name]), ['allowed_classes' => false]);
        $now = time();
        $invalid = [
            ['login_time', (string)$now],
            ['login_time', $now + 3600],
            ['login_time', $now - ServiceContainer::getConfig()['cookie_expire'] - 1],
            ['email', ['invalid']],
            ['permanent', 1],
            ['hash', ['invalid']],
        ];
        foreach ($invalid as [$field, $value]) {
            $modified = $cookie;
            $modified[$field] = $value;
            // Sign validly typed timestamps to exercise the lifetime check independently of the MAC.
            if ($field === 'login_time') {
                $modified['hash'] = hash_hmac('sha256', serialize([$value, $cookie['email'], $cookie['permanent']]), Auth::privateKey());
            }
            $_COOKIE[$name] = base64_encode(serialize($modified));
            $this->assertFalse(AuthCookie::hasAuthCookie(), $field);
        }

        unset($cookie['login_time']);
        $_COOKIE[$name] = base64_encode(serialize($cookie));
        $this->assertFalse(AuthCookie::hasAuthCookie());

        foreach ([base64_encode(serialize('not an array')), base64_encode('invalid'), '%%%'] as $value) {
            $_COOKIE[$name] = $value;
            $this->assertFalse(AuthCookie::hasAuthCookie());
        }
        $_COOKIE[$name] = ['invalid'];
        $this->assertFalse(AuthCookie::hasAuthCookie());
    }

    public function testProjectCookie(): void
    {
        $prj_id = ProjectSeeder::DEFAULT_PROJECT_ID;
        AuthCookie::setProjectCookie($prj_id);
        $this->assertEquals($prj_id, Auth::getCurrentProject());
    }
}
