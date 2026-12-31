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

namespace Eventum\Test\Db;

use DB_Helper;
use Eventum\Db\Adapter\AdapterInterface;
use Eventum\Test\TestCase;
use PDOException;
use UnexpectedValueException;

/**
 * Test DB layer to work as expected
 *
 * @group db
 */
class DbTest extends TestCase
{
    /**
     * @var AdapterInterface
     */
    private $db;

    public function setUp(): void
    {
        $this->db = DB_Helper::getInstance(false);
    }

    /**
     * @dataProvider quoteData
     */
    public function testQuote($input, $exp): void
    {
        $res = $this->db->escapeSimple($input);
        $this->assertEquals($exp, $res);
    }

    public function quoteData(): array
    {
        return [
            ["C'est La Vie", "C\\'est La Vie"],
            [['Jää-äär'], null],
        ];
    }

    /** @group query */
    public function testQuery(): void
    {
        $res = $this->db->query('update `user` set usr_lang=? where 1=0', ['en_US']);
        $this->assertEquals(true, $res);
    }

    /** @group getAll */
    public function testGetAllDefault(): void
    {
        $res = $this->db->getAll(
            'SELECT usr_id,usr_full_name,usr_email,usr_lang FROM `user` WHERE usr_id<=?', [2],
            AdapterInterface::DB_FETCHMODE_DEFAULT
        );
        $this->assertIsArray($res);
        $exp = [
            0 => [
                0 => 1,
                1 => 'system',
                2 => 'system-account@example.com',
                3 => null,
            ],
            1 => [
                0 => 2,
                1 => 'Admin User',
                2 => 'admin@example.com',
                3 => null,
            ],
        ];
        $this->assertEquals($exp, $res);
    }

    /** @group getAll */
    public function testGetAllAssoc(): void
    {
        $res = $this->db->getAll(
            'SELECT usr_id,usr_full_name,usr_email,usr_lang FROM `user` WHERE usr_id<=? AND usr_id!=42', [2],
            AdapterInterface::DB_FETCHMODE_ASSOC
        );
        $this->assertIsArray($res);
        $exp = [
            0 => [
                'usr_id' => 1,
                'usr_full_name' => 'system',
                'usr_email' => 'system-account@example.com',
                'usr_lang' => '',
            ],
            1 => [
                'usr_id' => 2,
                'usr_full_name' => 'Admin User',
                'usr_email' => 'admin@example.com',
                'usr_lang' => null,
            ],
        ];
        $this->assertEquals($exp, $res);
    }

    /** @group fetchAssoc */
    public function testFetchAssocDefault(): void
    {
        $res = $this->db->fetchAssoc(
            'SELECT usr_id,usr_full_name,usr_email,usr_lang FROM `user` WHERE usr_id<=?',
            [2],
            AdapterInterface::DB_FETCHMODE_DEFAULT
        );

        $this->assertIsArray($res);
        $exp = [
            1 => [
                0 => 'system',
                1 => 'system-account@example.com',
                2 => null,
            ],
            2 => [
                0 => 'Admin User',
                1 => 'admin@example.com',
                2 => null,
            ],
        ];
        $this->assertEquals($exp, $res);
    }

    /** @group fetchAssoc */
    public function testFetchAssocAssoc(): void
    {
        $res = $this->db->fetchAssoc(
            'SELECT usr_id,usr_full_name,usr_email,usr_lang FROM `user` WHERE usr_id<=?',
            [2],
            AdapterInterface::DB_FETCHMODE_ASSOC
        );

        $this->assertIsArray($res);
        $exp = [
            1 => [
                'usr_full_name' => 'system',
                'usr_email' => 'system-account@example.com',
                'usr_lang' => null,
            ],
            2 => [
                'usr_full_name' => 'Admin User',
                'usr_email' => 'admin@example.com',
                'usr_lang' => null,
            ],
        ];
        $this->assertEquals($exp, $res);
    }

    /**
     * fetchAssoc with tow columns behaves differently with Eventum\Db\DbPear.
     * you should really use fetchpair then
     *
     * @group fetchAssoc
     */
    public function testFetchAssoc(): void
    {
        $stmt = 'SELECT sta_id, sta_title FROM `status` ORDER BY sta_rank ASC';
        $res = $this->db->getPair($stmt);
        $exp = [
            1 => 'discovery',
            2 => 'requirements',
            3 => 'implementation',
            4 => 'evaluation and testing',
            5 => 'released',
            6 => 'killed',
        ];
        $this->assertEquals($exp, $res);
    }

    public function testIndexedResults(): void
    {
        $sql = "SELECT k, v FROM (
            SELECT 1 AS pos, 'item' AS k, 'first' AS v
            UNION ALL SELECT 2, '0', NULL
            UNION ALL SELECT 3, 'item', ?
        ) AS fixtures ORDER BY pos";
        $params = ['value' => 'last'];

        $this->assertSame(['item' => 'last', 0 => null], $this->db->getPair($sql, $params));
        $this->assertSame(['item' => ['last'], 0 => [null]], $this->db->fetchAssoc($sql, $params));
        $this->assertSame(
            ['item' => ['v' => 'last'], 0 => ['v' => null]],
            $this->db->fetchAssoc($sql, $params, AdapterInterface::DB_FETCHMODE_ASSOC)
        );
        $this->assertSame([], $this->db->fetchAssoc('SELECT 1, 2 LIMIT 0'));
        $this->assertSame([], $this->db->fetchAssoc('SELECT 1, 2 LIMIT 0', [], AdapterInterface::DB_FETCHMODE_ASSOC));
    }

    public function testFetchAssocKeepsColumnsNamedLikeTheKey(): void
    {
        $sql = "SELECT 'key' AS id, 'value' AS id, 'extra' AS `7`";
        $this->assertSame(
            ['key' => ['id' => 'value', 7 => 'extra']],
            $this->db->fetchAssoc($sql, [], AdapterInterface::DB_FETCHMODE_ASSOC)
        );
    }

    public function testFetchAssocRejectsUnsupportedModeBeforeExecution(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->db->fetchAssoc('invalid SQL', [], -1);
    }

    /** @dataProvider invalidPairColumns */
    public function testGetPairRequiresTwoColumnsForNonEmptyResults(string $sql): void
    {
        $this->assertSame([], $this->db->getPair($sql . ' LIMIT 0'));
        try {
            $this->db->getPair($sql);
            $this->fail('Expected getPair() to reject a row with the wrong column count');
        } catch (PDOException $e) {
            $this->assertSame('HY000', $e->getCode());
            $this->assertStringContainsString('2 columns', $e->getMessage());
        }
    }

    public function invalidPairColumns(): array
    {
        return [['SELECT 1'], ['SELECT 1, 2, 3']];
    }

    /** @group getColumn */
    public function testGetColumn(): void
    {
        $res = $this->db->getColumn(
            'SELECT usr_full_name FROM `user` WHERE usr_id<=?',
            [2]
        );

        $this->assertIsArray($res);
        $exp = [
            0 => 'system',
            1 => 'Admin User',
        ];
        $this->assertEquals($exp, $res);
    }

    /** @group getOne */
    public function testGetOne(): void
    {
        $res = $this->db->getOne(
            'SELECT usr_id FROM `user` WHERE usr_email=?', ['nosuchemail@.-']
        );
        $this->assertNull($res);

        $res = $this->db->getOne(
            'SELECT usr_id FROM `user` WHERE usr_email=?', ['admin@example.com']
        );
        $this->assertEquals(2, $res);
    }

    /** @group getPair */
    public function testGetPair(): void
    {
        $res = $this->db->getPair(
            'SELECT usr_id,usr_full_name FROM `user` WHERE usr_email=?', ['nosuchemail@.-']
        );
        $this->assertIsArray($res);
        $this->assertEmpty($res);

        $res = $this->db->getPair(
            'SELECT usr_id,usr_full_name FROM `user` WHERE usr_id<=2'
        );
        $this->assertIsArray($res);
        $exp = [1 => 'system', 2 => 'Admin User'];
        $this->assertEquals($exp, $res);
    }

    /** @group getRow */
    public function testGetRowDefault(): void
    {
        $res = $this->db->getRow(
            'SELECT usr_id,usr_full_name,usr_email,usr_lang FROM `user` WHERE usr_id<=?',
            [2], AdapterInterface::DB_FETCHMODE_DEFAULT
        );

        $this->assertIsArray($res);
        $exp = [
            0 => '1',
            1 => 'system',
            2 => 'system-account@example.com',
            3 => null,
        ];
        $this->assertEquals($exp, $res);
    }

    /** @group getRow */
    public function testGetRowAssoc(): void
    {
        $res = $this->db->getRow(
            'SELECT usr_id,usr_full_name,usr_email,usr_lang FROM `user` WHERE usr_id<=?',
            [2], AdapterInterface::DB_FETCHMODE_ASSOC
        );

        $this->assertIsArray($res);
        $exp = [
            'usr_id' => '1',
            'usr_full_name' => 'system',
            'usr_email' => 'system-account@example.com',
            'usr_lang' => null,
        ];
        $this->assertEquals($exp, $res);
    }

    public function testBuildSet(): void
    {
        $table = 'test_' . __FUNCTION__;
        $this->db->query("CREATE TEMPORARY TABLE $table (id INT, v1 CHAR(1), v2 CHAR(2))");

        $params = [
            'id' => 1,
            'v1' => 'a',
            'v2' => '22',
        ];
        $stmt = "INSERT INTO $table SET " . DB_Helper::buildSet($params);

        DB_Helper::getInstance()->query($stmt, $params);
        $this->assertTrue(true);
    }
}
