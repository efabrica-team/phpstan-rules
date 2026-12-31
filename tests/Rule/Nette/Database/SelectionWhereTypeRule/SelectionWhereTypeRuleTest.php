<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule;

use Efabrica\PHPStanRules\Resolver\NameResolver;
use Efabrica\PHPStanRules\Rule\Nette\Database\NetteDatabaseStructureProvider;
use Efabrica\PHPStanRules\Rule\Nette\Database\SelectionWhereTypeRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class SelectionWhereTypeRuleTest extends RuleTestCase
{
    private bool $allowBooleanIntegers = false;

    private bool $checkExplicitMixed = false;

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
                'default' => ['users' => TestStructure::columns()],
                'reporting' => ['users' => ReportingStructure::columns()],
            ]),
            [
                'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionWhereTypeRule\\Fixtures\\SelectionWhere::$defaultExplorer' => 'default',
                'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionWhereTypeRule\\Fixtures\\SelectionWhere::$reportingExplorer' => 'reporting',
                'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionWhereTypeRule\\Fixtures\\MixedSelection::$explorer' => 'default',
            ],
            $this->allowBooleanIntegers,
            $this->checkExplicitMixed,
            false,
        );
    }

    public function testWhereValueTypes(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/SelectionWhere.php'], [
            ["Column 'users.id' expects int, string given.", 31],
            ["Column 'users.name' expects string, int given.", 32],
            ["Column 'users.active' expects bool, string given.", 33],
            ["Column 'users.score' expects float, string given.", 34],
            ["Column 'users.amount' expects decimal, true given.", 35],
            ["Column 'users.created' expects datetime, int given.", 36],
            ["Column 'users.payload' expects bin, int given.", 37],
            ["Column 'users.required_text' is not nullable, but NULL is used in the condition.", 43],
            ["Column 'users.required_text' is not nullable, but NULL is used in the condition.", 44],
            ["Column 'users.required_at' is not nullable, but NULL is used in the condition.", 45],
            ["Column 'users.required_at' is not nullable, but NULL is used in the condition.", 46],
            ["Unknown column 'users.unknown'.", 50],
            ["Column 'users.id' expects string, int given.", 53],
            ["Column 'users.id' expects int, string given.", 55],
            ["Column 'users.id' expects int[], array<int, int|string> given.", 61],
            ["Unknown column 'users.unknown'.", 65],
            [
                "Unknown table 'accounts' for Explorer property 'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionWhereTypeRule\\Fixtures\\SelectionWhere::\$defaultExplorer'.",
                67,
                "Check netteDatabaseSelectionConnectionMap for Explorer property 'Efabrica\\PHPStanRules\\Tests\\Rule\\Nette\\Database\\SelectionWhereTypeRule\\Fixtures\\SelectionWhere::\$defaultExplorer'.",
            ],
        ]);
    }

    public function testMixedIsIgnoredWhenMixedChecksAreDisabled(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/MixedSelection.php'], []);
    }

    public function testMixedIsReportedWhenExplicitMixedChecksAreEnabled(): void
    {
        $this->checkExplicitMixed = true;
        $this->analyse([__DIR__ . '/Fixtures/MixedSelection.php'], [
            ["Column 'users.id' expects int, mixed given.", 16],
        ]);
    }

    public function testBooleanIntegersAreRejectedByDefault(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/BooleanIntegerWhere.php'], [
            ["Column 'users.is_active' expects bool, int given.", 16],
            ["Column 'users.is_active' expects bool, int given.", 17],
        ]);
    }

    public function testBooleanIntegersCanBeEnabled(): void
    {
        $this->allowBooleanIntegers = true;
        $this->analyse([__DIR__ . '/Fixtures/BooleanIntegerWhere.php'], []);
    }
}
