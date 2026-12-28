<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule;

use Efabrica\PHPStanRules\Resolver\NameResolver;
use Efabrica\PHPStanRules\Rule\Nette\Database\NetteDatabaseStructureProvider;
use Efabrica\PHPStanRules\Rule\Nette\Database\SelectionWhereTypeRule;
use Nette\Database\IStructure;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class SelectionWhereTypeRuleTest extends RuleTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../../../../../extension.neon',
            __DIR__ . '/../../../../../rules.neon',
        ];
    }

    protected function getRule(): Rule
    {
        return new SelectionWhereTypeRule(
            new NameResolver(),
            new NetteDatabaseStructureProvider([
                'default' => new TestStructure(),
                'reporting' => new ReportingStructure(),
            ]),
            [
                'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionWhereTypeRule\\Fixtures\\SelectionWhere::$defaultExplorer' => 'default',
                'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionWhereTypeRule\\Fixtures\\SelectionWhere::$reportingExplorer' => 'reporting',
            ],
        );
    }

    public function testWhereValueTypes(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/SelectionWhere.php'], [
            ["Column 'users.id' expects int, string given.", 28],
            ["Column 'users.name' expects string, int given.", 29],
            ["Column 'users.active' expects bool, string given.", 30],
            ["Column 'users.score' expects float, string given.", 31],
            ["Column 'users.amount' expects decimal, true given.", 32],
            ["Column 'users.created' expects datetime, int given.", 33],
            ["Column 'users.payload' expects bin, int given.", 34],
            ["Column 'users.required_text' is not nullable, but NULL is used in the condition.", 40],
            ["Column 'users.required_text' is not nullable, but NULL is used in the condition.", 41],
            ["Column 'users.required_at' is not nullable, but NULL is used in the condition.", 42],
            ["Column 'users.required_at' is not nullable, but NULL is used in the condition.", 43],
            ["Unknown column 'users.unknown'.", 47],
            ["Column 'users.id' expects string, int given.", 50],
        ]);
    }
}

class TestStructure implements IStructure
{
    public function getTables(): array { return [['name' => 'users']]; }

    public function getColumns(string $table): array
    {
        return [
            ['name' => 'id', 'nativetype' => 'INT'],
            ['name' => 'name', 'nativetype' => 'VARCHAR'],
            ['name' => 'active', 'nativetype' => 'BOOL'],
            ['name' => 'score', 'nativetype' => 'FLOAT'],
            ['name' => 'amount', 'nativetype' => 'DECIMAL'],
            ['name' => 'created', 'nativetype' => 'DATETIME'],
            ['name' => 'payload', 'nativetype' => 'BLOB'],
            ['name' => 'birthday', 'nativetype' => 'DATE'],
            ['name' => 'nullable_text', 'nativetype' => 'VARCHAR', 'nullable' => true],
            ['name' => 'required_text', 'nativetype' => 'VARCHAR', 'nullable' => false],
            ['name' => 'start_at', 'nativetype' => 'DATETIME', 'nullable' => true],
            ['name' => 'required_at', 'nativetype' => 'DATETIME', 'nullable' => false],
        ];
    }

    public function getPrimaryKey(string $table): string|array|null { return 'id'; }
    public function getPrimaryAutoincrementKey(string $table): ?string { return 'id'; }
    public function getPrimaryKeySequence(string $table): ?string { return null; }
    public function getHasManyReference(string $table): ?array { return []; }
    public function getBelongsToReference(string $table): ?array { return []; }
    public function rebuild(): void {}
    public function isRebuilt(): bool { return false; }
}

final class ReportingStructure extends TestStructure
{
    public function getColumns(string $table): array
    {
        return [
            ['name' => 'id', 'nativetype' => 'VARCHAR'],
        ];
    }
}
