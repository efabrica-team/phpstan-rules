<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Rule\Nette\Database\SelectionWhereTypeRule\Fixtures;

use DateTimeImmutable;
use Nette\Database\Explorer;

final class SelectionWhere
{
    private Explorer $defaultExplorer;

    private Explorer $reportingExplorer;

    private Explorer $unmappedExplorer;

    public function check(Explorer $explorer, ?string $nullableText): void
    {
        $this->defaultExplorer = $explorer;
        $id = '1';
        $name = 123;
        $active = 'yes';
        $score = '10';
        $amount = true;
        $created = 123;
        $payload = 123;
        $date = '2026-12-27';
        $dateTime = new DateTimeImmutable();

        $this->defaultExplorer->table('users')->where('id = ?', $id);
        $this->defaultExplorer->table('users')->where(['name' => $name]);
        $this->defaultExplorer->table('users')->where('active = ?', $active);
        $this->defaultExplorer->table('users')->where('score = ?', $score);
        $this->defaultExplorer->table('users')->where(['amount' => $amount]);
        $this->defaultExplorer->table('users')->where('created = ?', $created);
        $this->defaultExplorer->table('users')->where(['payload' => $payload]);
        $this->defaultExplorer->table('users')->where('birthday = ?', $date);
        $this->defaultExplorer->table('users')->where('created = ?', $dateTime);
        $this->defaultExplorer->table('users')->where(['nullable_text' => null]);
        $this->defaultExplorer->table('users')->where(['nullable_text !=' => null]);
        $this->defaultExplorer->table('users')->where('start_at > now() OR start_at IS NULL');
        $this->defaultExplorer->table('users')->where(['required_text' => null]);
        $this->defaultExplorer->table('users')->where(['required_text !=' => null]);
        $this->defaultExplorer->table('users')->where('required_at IS NULL');
        $this->defaultExplorer->table('users')->where('required_at IS NOT NULL');

        $this->defaultExplorer->table('users')->where('id = ?', 1);
        $this->defaultExplorer->table('users')->where(['name' => 'Alice', 'active' => true]);
        $this->defaultExplorer->table('users')->where('unknown = ?', $id);

        $this->reportingExplorer = $explorer;
        $this->reportingExplorer->table('users')->where('id = ?', 1);

        $this->defaultExplorer->table('users')->wherePrimary($id)->limit(1)->fetch();

        $ids = [1, 2, 3];
        $this->defaultExplorer->table('users')->where('id', $ids);

        $mixedIds = [1, '2'];
        $this->defaultExplorer->table('users')->where('id', $mixedIds);

        $this->unmappedExplorer = $explorer;
        $this->unmappedExplorer->table('users')->where('id', 1);
        $this->unmappedExplorer->table('users')->where('unknown', 1);
        $this->defaultExplorer->table('users')->where(['nullable_text' => $nullableText]);
        $this->defaultExplorer->table('accounts')->wherePrimary($id);
    }
}
