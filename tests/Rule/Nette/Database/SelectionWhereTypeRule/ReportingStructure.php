<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule;

final class ReportingStructure
{
    public static function columns(): array
    {
        return [
            ['name' => 'id', 'nativetype' => 'VARCHAR', 'primary' => true],
        ];
    }
}
