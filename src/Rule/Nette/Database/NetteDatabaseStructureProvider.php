<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Rule\Nette\Database;

use Nette\Database\Explorer;
use Nette\Database\Helpers;
use Nette\Database\IStructure;
use Throwable;
use function array_values;
use function count;
use function is_bool;
use function is_string;

/** Reads and normalizes metadata exposed by Nette Database. */
final class NetteDatabaseStructureProvider
{
    /** @var array<string, IStructure> */
    private readonly array $structures;

    /**
     * @param array<string, IStructure|Explorer> $structures
     */
    public function __construct(array $structures = [])
    {
        $normalizedStructures = [];
        foreach ($structures as $name => $configuredStructure) {
            $normalizedStructures[$name] = $configuredStructure instanceof Explorer
                ? $configuredStructure->getStructure()
                : $configuredStructure;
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
        return is_string($nativeType) ? Helpers::detectType($nativeType) : null;
    }

    public function getColumnNullable(string $table, string $column, ?string $connection = null): ?bool
    {
        $columnMetadata = $this->getColumn($table, $column, $connection);
        return is_bool($columnMetadata['nullable'] ?? null) ? $columnMetadata['nullable'] : null;
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        foreach ($this->getStructures($connection) as $structure) {
            try {
                foreach ($structure->getTables() as $tableMetadata) {
                    if (($tableMetadata['name'] ?? null) === $table || ($tableMetadata['fullName'] ?? null) === $table) {
                        return true;
                    }
                }
            } catch (Throwable) {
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
                foreach ($structure->getColumns($table) as $columnMetadata) {
                    if (($columnMetadata['name'] ?? null) === $column) {
                        return $columnMetadata;
                    }
                }
            } catch (Throwable) {
                // Unavailable metadata is not an analysis error.
            }
        }

        return null;
    }

    /** @return list<IStructure> */
    private function getStructures(?string $connection): array
    {
        if ($connection !== null && isset($this->structures[$connection])) {
            return [$this->structures[$connection]];
        }

        // Without an explicit route, inspecting an arbitrary schema would be
        // unsafe when multiple connections contain the same table names.
        return count($this->structures) === 1 ? array_values($this->structures) : [];
    }
}
