<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Rule\Nette\Database;

use Nette\Database\Helpers;
use Nette\Database\IStructure;
use Throwable;
use function array_keys;
use function array_map;
use function array_values;
use function count;
use function is_bool;
use function is_int;
use function is_string;
use function preg_match;
use function strcasecmp;
use function trim;

/** Reads and normalizes metadata exposed by Nette Database. */
final class NetteDatabaseStructureProvider
{
    /** @var array<string, IStructure|array<string, list<array<string, mixed>>>> */
    private array $structures;

    /**
     * @param array<string, IStructure|array<string, list<array<string, mixed>>>> $structures
     */
    public function __construct(array $structures = [])
    {
        $normalizedStructures = [];
        foreach ($structures as $name => $configuredStructure) {
            $normalizedStructures[$name] = $configuredStructure;
        }
        $this->structures = $normalizedStructures;
    }

    public function getColumnType(string $table, string $column, ?string $connection = null): ?string
    {
        $columnMetadata = $this->getColumn($table, $column, $connection);
        if ($columnMetadata === null) {
            return null;
        }

        $nativeType = $columnMetadata['nativetype'] ?? null;
        if (!is_string($nativeType)) {
            return null;
        }

        // MySQL has no boolean storage type. TINYINT(1) is the conventional
        // representation used for boolean application values. Nette's MySQL
        // driver exposes this as nativetype=TINYINT and size=1.
        $size = $columnMetadata['size'] ?? null;
        if ((preg_match('/^tinyint\s*\(\s*1\s*\)$/i', trim($nativeType)) === 1)
            || (strcasecmp(trim($nativeType), 'tinyint') === 0 && is_int($size) && $size === 1)
        ) {
            return 'bool';
        }

        return Helpers::detectType($nativeType);
    }

    public function getColumnNullable(string $table, string $column, ?string $connection = null): ?bool
    {
        $columnMetadata = $this->getColumn($table, $column, $connection);
        return is_bool($columnMetadata['nullable'] ?? null) ? $columnMetadata['nullable'] : null;
    }

    /**
     * @return string|list<string>|null
     */
    public function getPrimaryKey(string $table, ?string $connection = null)
    {
        foreach ($this->getStructures($connection) as $structure) {
            if ($structure instanceof IStructure) {
                return $structure->getPrimaryKey($table);
            }

            $primaryColumns = [];
            foreach ($this->getColumns($structure, $table) as $columnMetadata) {
                if (($columnMetadata['primary'] ?? false) === true && is_string($columnMetadata['name'] ?? null)) {
                    $primaryColumns[] = $columnMetadata['name'];
                }
            }

            if ($primaryColumns !== []) {
                return count($primaryColumns) === 1 ? $primaryColumns[0] : $primaryColumns;
            }
        }

        return null;
    }

    public function hasStructure(string $connection): bool
    {
        return isset($this->structures[$connection]);
    }

    public function hasMultipleStructures(): bool
    {
        return count($this->structures) > 1;
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        foreach ($this->getStructures($connection) as $structure) {
            try {
                foreach ($this->getTables($structure) as $tableMetadata) {
                    if (($tableMetadata['name'] ?? null) === $table || ($tableMetadata['fullName'] ?? null) === $table) {
                        return true;
                    }
                }
            } catch (Throwable $exception) {
                // Unavailable metadata is not an analysis error.
            }
        }

        return false;
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        return $this->getColumn($table, $column, $connection) !== null;
    }

    /** @return array<string, mixed>|null */
    private function getColumn(string $table, string $column, ?string $connection): ?array
    {
        foreach ($this->getStructures($connection) as $structure) {
            try {
                foreach ($this->getColumns($structure, $table) as $columnMetadata) {
                    if (($columnMetadata['name'] ?? null) === $column) {
                        return $columnMetadata;
                    }
                }
            } catch (Throwable $exception) {
                // Unavailable metadata is not an analysis error.
            }
        }

        return null;
    }

    /** @return list<IStructure|array<string, list<array<string, mixed>>>> */
    private function getStructures(?string $connection): array
    {
        if ($connection !== null && isset($this->structures[$connection])) {
            return [$this->structures[$connection]];
        }

        // Without an explicit route, inspecting an arbitrary schema would be
        // unsafe when multiple connections contain the same table names.
        return count($this->structures) === 1 ? array_values($this->structures) : [];
    }

    /**
     * @param IStructure|array<string, list<array<string, mixed>>> $structure
     * @return list<array<string, mixed>>
     */
    private function getTables($structure): array
    {
        if ($structure instanceof IStructure) {
            return $structure->getTables();
        }

        return array_map(static fn (string $name): array => ['name' => $name], array_keys($structure));
    }

    /**
     * @param IStructure|array<string, list<array<string, mixed>>> $structure
     * @return list<array<string, mixed>>
     */
    private function getColumns($structure, string $table): array
    {
        return $structure instanceof IStructure ? $structure->getColumns($table) : ($structure[$table] ?? []);
    }
}
