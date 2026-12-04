<?php
declare(strict_types=1);

namespace Oro\Tests\Connection;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

class TestUtil
{
    /** @var EntityManager */
    private static $entityManager;

    /**
     * @throws \RuntimeException
     */
    public static function getEntityManager(): EntityManager
    {
        if (!self::$entityManager && self::hasRequiredConnectionParams()) {
            $dbParams = self::getConnectionParams();
            $entitiesPath = \realpath(__DIR__ . '/../../Entities');

            $config = ORMSetup::createAttributeMetadataConfiguration([$entitiesPath], true);
            if (\PHP_VERSION_ID >= 80400 && \method_exists($config, 'enableNativeLazyObjects')) {
                $config->enableNativeLazyObjects(true);
            }
            $connection = DriverManager::getConnection($dbParams);
            if ($connection->getDatabasePlatform() instanceof SQLitePlatform) {
                // SQLite has no built-in MD5 function.
                $connection->getNativeConnection()->sqliteCreateFunction('md5', 'md5', 1);
            }
            self::$entityManager = new EntityManager($connection, $config);
        }

        if (self::$entityManager) {
            return self::$entityManager;
        }

        throw new \RuntimeException('Database connection not configured');
    }

    private static function hasRequiredConnectionParams(): bool
    {
        return isset(
            $GLOBALS['db_type'],
            $GLOBALS['db_username'],
            $GLOBALS['db_password'],
            $GLOBALS['db_host'],
            $GLOBALS['db_name'],
            $GLOBALS['db_port']
        );
    }

    private static function getConnectionParams(): array
    {
        $connectionParams = [
            'driver' => $GLOBALS['db_type'],
            'user' => $GLOBALS['db_username'],
            'password' => $GLOBALS['db_password'],
            'host' => $GLOBALS['db_host'],
            'dbname' => $GLOBALS['db_name'],
            'port' => $GLOBALS['db_port']
        ];

        if (isset($GLOBALS['db_server'])) {
            $connectionParams['server'] = $GLOBALS['db_server'];
        }

        if (isset($GLOBALS['db_unix_socket'])) {
            $connectionParams['unix_socket'] = $GLOBALS['db_unix_socket'];
        }

        if (isset($GLOBALS['db_path'])) {
            $connectionParams['path'] = $GLOBALS['db_path'];
        }

        return $connectionParams;
    }

    /**
     * @throws \Exception
     * @throws \Doctrine\DBAL\Exception
     */
    public static function getPlatformName(): string
    {
        $entityManager = self::getEntityManager();

        $platform = $entityManager->getConnection()->getDatabasePlatform();

        if ($platform instanceof AbstractMySQLPlatform) {
            return 'mysql';
        } elseif ($platform instanceof PostgreSQLPlatform) {
            return 'postgresql';
        } elseif ($platform instanceof SQLitePlatform) {
            return 'sqlite';
        }

        throw new \Exception(sprintf('Platform "%s" not supported', $platform::class));
    }
}
