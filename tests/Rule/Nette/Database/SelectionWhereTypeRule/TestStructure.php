<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule;

final class TestStructure
{
    public static function columns(): array
    {
        return [
            ['name' => 'id', 'nativetype' => 'INT', 'primary' => true],
            ['name' => 'name', 'nativetype' => 'VARCHAR'],
            ['name' => 'active', 'nativetype' => 'BOOL'],
            // This is the shape returned by Nette's MySQL driver for TINYINT(1).
            ['name' => 'is_active', 'nativetype' => 'TINYINT', 'size' => 1],
            ['name' => 'score', 'nativetype' => 'FLOAT'],
            ['name' => 'amount', 'nativetype' => 'DECIMAL'],
            ['name' => 'created', 'nativetype' => 'DATETIME'],
            ['name' => 'payload', 'nativetype' => 'BLOB'],
            ['name' => 'birthday', 'nativetype' => 'DATE'],
            ['name' => 'nullable_text', 'nativetype' => 'VARCHAR', 'nullable' => true],
            ['name' => 'note', 'nativetype' => 'TEXT', 'nullable' => true],
            ['name' => 'required_text', 'nativetype' => 'VARCHAR', 'nullable' => false],
            ['name' => 'start_at', 'nativetype' => 'DATETIME', 'nullable' => true],
            ['name' => 'required_at', 'nativetype' => 'DATETIME', 'nullable' => false],
        ];
    }
}
