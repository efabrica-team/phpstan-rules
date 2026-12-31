<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionInsertUpdateTypeRule;

use Efabrica\PHPStanRules\Resolver\NameResolver;
use Efabrica\PHPStanRules\Rule\Nette\Database\NetteDatabaseStructureProvider;
use Efabrica\PHPStanRules\Rule\Nette\Database\SelectionInsertUpdateTypeRule;
use Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule\ReportingStructure;
use Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule\TestStructure;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class SelectionInsertUpdateTypeRuleTest extends RuleTestCase
{
    private bool $allowBooleanIntegers = false;

    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../../../../../extension.neon',
            __DIR__ . '/../../../../../rules.neon',
        ];
    }

    protected function getRule(): Rule
    {
        return new SelectionInsertUpdateTypeRule(
            new NameResolver(),
            new NetteDatabaseStructureProvider([
                'default' => ['users' => TestStructure::columns()],
                'reporting' => ['users' => ReportingStructure::columns()],
            ]),
            [
                'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionInsertUpdateTypeRule\\Fixtures\\SelectionWrite::$explorer' => 'default',
            ],
            $this->allowBooleanIntegers,
        );
    }

    public function testInsertAndUpdateValueTypes(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/SelectionWrite.php'], [
            ["Column 'users.id' expects int, string given.", 17],
            ["Column 'users.name' expects string, int given.", 18],
            ["Column 'users.required_text' is not nullable, but NULL is assigned.", 19],
            ["Unknown column 'users.unknown'.", 20],
            ["Column 'users.name' expects string, int given.", 28],
            [
                "Unknown table 'accounts' for Explorer property 'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionInsertUpdateTypeRule\\Fixtures\\SelectionWrite::\$explorer'.",
                30,
                "Check netteDatabaseSelectionConnectionMap for Explorer property 'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionInsertUpdateTypeRule\\Fixtures\\SelectionWrite::\$explorer'.",
            ],
            ["Column 'users.is_active' expects bool, int given.", 31],
            ["Column 'users.is_active' expects bool, string given.", 32],
        ]);
    }

    public function testBooleanIntegersAreRejectedByDefault(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/BooleanIntegerWrite.php'], [
            ["Column 'users.is_active' expects bool, int given.", 16],
            ["Column 'users.is_active' expects bool, int given.", 17],
        ]);
    }

    public function testBooleanIntegersCanBeEnabled(): void
    {
        $this->allowBooleanIntegers = true;
        $this->analyse([__DIR__ . '/Fixtures/BooleanIntegerWrite.php'], []);
    }
}
