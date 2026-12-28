<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule\Fixtures;

use Nette\Database\Explorer;

final class MixedSelection
{
    private Explorer $explorer;

    public function check(Explorer $explorer, $id): void
    {
        $this->explorer = $explorer;
        $this->explorer->table('users')->where('id', $id);
    }
}
