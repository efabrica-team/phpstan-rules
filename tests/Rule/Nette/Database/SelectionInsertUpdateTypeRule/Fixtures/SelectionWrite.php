<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionInsertUpdateTypeRule\Fixtures;

use Nette\Database\Explorer;

final class SelectionWrite
{
    private Explorer $explorer;

    public function check(Explorer $explorer, $id, ?string $note): void
    {
        $this->explorer = $explorer;

        $this->explorer->table('users')->insert(['id' => '1']);
        $this->explorer->table('users')->insert(['name' => 123]);
        $this->explorer->table('users')->insert(['required_text' => null]);
        $this->explorer->table('users')->insert(['unknown' => 1]);

        $this->explorer->table('users')->insert(['id' => 1, 'name' => 'Alice']);
        $this->explorer->table('users')->insert(['is_active' => true]);
        $this->explorer->table('users')->insert(['nullable_text' => null]);
        $this->explorer->table('users')->insert(['nullable_text' => $note]);
        $this->explorer->table('users')->update(['id' => $id]);
        $this->explorer->table('users')->update(['id' => 1]);
        $this->explorer->table('users')->where('id', 1)->update(['name' => 123]);

        $this->explorer->table('accounts')->insert(['id' => 1]);
        $this->explorer->table('users')->insert(['is_active' => 1]);
        $this->explorer->table('users')->update(['is_active' => '1']);
    }
}
