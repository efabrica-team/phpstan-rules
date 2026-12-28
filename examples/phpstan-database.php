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
$connectionByServiceId = [];
foreach ($container->findByType(Explorer::class) as $serviceId) {
    if (preg_match('/^database\.([^.]+)\.(?:context|explorer)$/', $serviceId, $matches) !== 1) {
        continue;
    }

    $explorer = $container->getService($serviceId);
    if (!$explorer instanceof Explorer) {
        continue;
    }

    $connectionName = $matches[1];
    $connectionByServiceId[$serviceId] = $connectionName;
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

// The container can tell us which connection a service belongs to, but it
// cannot tell us which Explorer service was injected into a PHP property.
// The default connection does not need to be listed here. Keep only the
// application-specific exceptions next to the bootstrap and convert the
// service references to the connection names used above.
$explorerProperties = [
    'App\\Repository\\UserRepository::$defaultExplorer' => 'database.default.context',
    'App\\Repository\\ReportRepository::$application1Explorer' => 'database.application1.context',
];

$connectionMap = [];
foreach ($explorerProperties as $property => $serviceId) {
    if (isset($connectionByServiceId[$serviceId])) {
        $connectionMap[$property] = $connectionByServiceId[$serviceId];
    }
}

return [
    'parameters' => [
        'netteDatabaseStructures' => $structures,
        'netteDatabaseSelectionConnectionMap' => $connectionMap,
    ],
];
