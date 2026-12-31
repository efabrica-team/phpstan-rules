<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionInsertUpdateTypeRule\Fixtures;

use Nette\Database\Explorer;

final class BooleanIntegerWrite
{
    private Explorer $explorer;

    public function check(Explorer $explorer): void
    {
        $this->explorer = $explorer;
        $this->explorer->table('users')->insert(['is_active' => 0]);
        $this->explorer->table('users')->update(['is_active' => 1]);
    }
}
