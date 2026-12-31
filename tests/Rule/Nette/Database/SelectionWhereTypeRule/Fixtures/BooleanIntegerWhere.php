<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule\Fixtures;

use Nette\Database\Explorer;

final class BooleanIntegerWhere
{
    private Explorer $explorer;

    public function check(Explorer $explorer): void
    {
        $this->explorer = $explorer;
        $this->explorer->table('users')->where('is_active', 0);
        $this->explorer->table('users')->where('is_active', 1);
    }
}
