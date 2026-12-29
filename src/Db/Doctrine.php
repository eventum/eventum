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

namespace Eventum\Db;

use BadMethodCallException;
use DB_Helper;
use Eventum\Model\Repository;
use Eventum\ServiceContainer;

/**
 * @method static Repository\CommitFileRepository getCommitFileRepository()
 * @method static Repository\CommitRepository getCommitRepository()
 * @method static Repository\CustomFieldRepository getCustomFieldRepository()
 * @method static Repository\EmailAccountRepository getEmailAccountRepository()
 * @method static Repository\IssueAssociationRepository getIssueAssociationRepository()
 * @method static Repository\IssueHistoryRepository getIssueHistoryRepository()
 * @method static Repository\IssuePartnerRepository getIssuePartnerRepository()
 * @method static Repository\IssueRepository getIssueRepository()
 * @method static Repository\PartnerProjectRepository getPartnerProjectRepository()
 * @method static Repository\ProjectRepository getProjectRepository()
 * @method static Repository\RemoteLinkRepository getRemoteLinkRepository()
 * @method static Repository\SearchProfileRepository getSearchProfileRepository()
 * @method static Repository\StatusRepository getStatusRepository()
 * @method static Repository\UserPreferenceRepository getUserPreferenceRepository()
 * @method static Repository\UserRepository getUserRepository()
 */
class Doctrine
{
    /**
     * Helper to return db dsn for symfony bridge
     */
    public static function getUrl(): ?string
    {
        $config = DB_Helper::getConfig();
        if (!$config) {
            return null;
        }

        $socket = $config['socket'] ?? null;
        if ($socket) {
            // socket-based connection (MariaDB may be socket-only)
            return sprintf(
                'mysql://%s:%s@localhost/%s?unix_socket=%s',
                $config['username'],
                $config['password'],
                $config['database'],
                $socket
            );
        }

        return sprintf(
            'mysql://%s:%s@%s:%d/%s',
            $config['username'],
            $config['password'],
            $config['hostname'],
            $config['port'],
            $config['database']
        );
    }

    public static function __callStatic($method, array $arguments = [])
    {
        static $repos;

        if (preg_match('/get(\w+)Repository/', $method, $m)) {
            $class = '\\Eventum\\Model\\Entity\\' . $m[1];

            return $repos[$class] ?? $repos[$class] = ServiceContainer::getEntityManager()
                    ->getRepository($class);
        }

        throw new BadMethodCallException($method);
    }
}
