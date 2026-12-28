<?php

declare(strict_types=1);

use Nette\Database\Explorer;
use Nette\DI\Container;

/**
 * Example application-specific PHPStan configuration.
 *
 * Copy this file to the application root and adjust the bootstrap path if
 * necessary. The application bootstrap is responsible for loading all config
 * files and returning the DI container.
 */
/** @var Container $container */
$container = require __DIR__ . '/app/bootstrap.php';

$structures = [];
foreach ($container->findByType(Explorer::class) as $serviceId) {
    if (preg_match('/^database\.([^.]+)\.(?:context|explorer)$/', $serviceId, $matches) !== 1) {
        continue;
    }

    $explorer = $container->getService($serviceId);
    if (!$explorer instanceof Explorer) {
        continue;
    }

    $connectionName = $matches[1];
    if (isset($structures[$connectionName])) {
        continue;
    }

    $structure = $explorer->getStructure();
    $tables = [];
    foreach ($structure->getTables() as $tableMetadata) {
        $tableName = $tableMetadata['fullName'] ?? $tableMetadata['name'] ?? null;
        if (is_string($tableName)) {
            $tables[$tableName] = $structure->getColumns($tableName);
        }
    }
    $structures[$connectionName] = $tables;
}

return [
    'parameters' => [
        'netteDatabaseStructures' => $structures,
    ],
];
