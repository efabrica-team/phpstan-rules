<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Tests\Type\DynamicMethodReturnType;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class PhpStormMetaDynamicMethodReturnTypeExtensionTest extends TypeInferenceTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../../../extension.neon',
            __DIR__ . '/../../../rules.neon',
            __DIR__ . '/config.neon',
        ];
    }

    #[DataProvider('dataProvider')]
    public function testFileAsserts(
        string $assertType,
        string $file,
        ...$args
    ): void {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    public static function dataProvider(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__ . '/Fixtures/PhpStormMetaDynamicMethodReturnType.php');
    }
}
