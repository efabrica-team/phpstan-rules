<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Rule\Nette\Database;

use Efabrica\PHPStanRules\Resolver\NameResolver;
use Nette\Database\Table\Selection;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\BooleanType;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;
use PHPStan\Type\VerbosityLevel;
use function sprintf;
use function in_array;
use function strtolower;

/** @implements Rule<MethodCall> */
final class SelectionInsertUpdateTypeRule implements Rule
{
    private NameResolver $nameResolver;

    private NetteDatabaseStructureProvider $structure;

    /** @var array<string, string> */
    private array $connectionMap;

    private bool $allowBooleanIntegers;

    private bool $checkExplicitMixed;

    private bool $checkImplicitMixed;

    /**
     * @param array<string, string> $connectionMap keyed by FQCN::$property
     */
    public function __construct(
        NameResolver $nameResolver,
        NetteDatabaseStructureProvider $structure,
        array $connectionMap = [],
        bool $allowBooleanIntegers = false,
        bool $checkExplicitMixed = false,
        bool $checkImplicitMixed = false,
    ) {
        $this->nameResolver = $nameResolver;
        $this->structure = $structure;
        $this->connectionMap = $connectionMap;
        $this->allowBooleanIntegers = $allowBooleanIntegers;
        $this->checkExplicitMixed = $checkExplicitMixed;
        $this->checkImplicitMixed = $checkImplicitMixed;
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $methodName = $this->nameResolver->resolve($node->name);
        if ($methodName !== 'insert' && $methodName !== 'update') {
            return [];
        }
        if (!(new ObjectType(Selection::class))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        $table = $this->resolveTable($node->var);
        $values = $node->getArgs()[0]->value ?? null;
        if ($table === null || !$values instanceof Array_) {
            return [];
        }

        $connectionReference = $this->resolveConnectionReference($node->var, $scope);
        $connection = $this->resolveConnection($connectionReference);
        if ($connection === null) {
            return [RuleErrorBuilder::message(sprintf(
                "Unable to determine the database structure for '%s'. Configure netteDatabaseSelectionConnectionMap.",
                $connectionReference,
            ))
                ->identifier('efabrica.netteDatabaseSelectionMissingConnectionMapping')
                ->build()];
        }
        if (!$this->structure->hasStructure($connection)) {
            return [RuleErrorBuilder::message(sprintf(
                "Database structure '%s' configured for '%s' was not found.",
                $connection,
                $connectionReference,
            ))
                ->identifier('efabrica.netteDatabaseSelectionMissingStructure')
                ->build()];
        }
        if (!$this->structure->hasTable($table, $connection)) {
            return [$this->unknownTableError($table, $connectionReference)];
        }

        $errors = [];
        foreach ($values->items as $item) {
            if (!$item->key instanceof String_) {
                continue;
            }

            $column = $item->key->value;
            if (!$this->structure->hasColumn($table, $column, $connection)) {
                $errors[] = RuleErrorBuilder::message(sprintf("Unknown column '%s.%s'.", $table, $column))
                    ->identifier('efabrica.netteDatabaseSelectionWriteUnknownColumn')
                    ->build();
                continue;
            }

            $value = $item->value;
            if ($this->isNullExpression($value)) {
                if ($this->structure->getColumnNullable($table, $column, $connection) === false) {
                    $errors[] = RuleErrorBuilder::message(sprintf(
                        "Column '%s.%s' is not nullable, but NULL is assigned.",
                        $table,
                        $column,
                    ))
                        ->identifier('efabrica.netteDatabaseSelectionWriteNullOnNonNullable')
                        ->build();
                }
                continue;
            }

            $valueType = $scope->getType($value);
            if ($valueType instanceof MixedType && !$this->checkExplicitMixed && !$this->checkImplicitMixed) {
                continue;
            }

            if (TypeCombinator::containsNull($valueType)) {
                if ($this->structure->getColumnNullable($table, $column, $connection) === false) {
                    $errors[] = RuleErrorBuilder::message(sprintf(
                        "Column '%s.%s' is not nullable, but NULL is assigned.",
                        $table,
                        $column,
                    ))
                        ->identifier('efabrica.netteDatabaseSelectionWriteNullOnNonNullable')
                        ->build();
                }
                $valueType = TypeCombinator::removeNull($valueType);
            }

            $databaseType = $this->structure->getColumnType($table, $column, $connection);
            if ($databaseType === null || $this->isCompatible($databaseType, $valueType)) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                "Column '%s.%s' expects %s, %s given.",
                $table,
                $column,
                $databaseType,
                $valueType->describe(VerbosityLevel::typeOnly()),
            ))
                ->identifier('efabrica.netteDatabaseSelectionWriteType')
                ->build();
        }

        return $errors;
    }

    private function resolveTable(Expr $expr): ?string
    {
        while ($expr instanceof MethodCall) {
            if ($this->nameResolver->resolve($expr->name) === 'table') {
                $arg = $expr->getArgs()[0] ?? null;
                return $arg !== null && $arg->value instanceof String_ ? $arg->value->value : null;
            }
            $expr = $expr->var;
        }

        return null;
    }

    private function resolveConnection(?string $connectionReference): ?string
    {
        if ($connectionReference !== null && isset($this->connectionMap[$connectionReference])) {
            return $this->connectionMap[$connectionReference];
        }

        if ($this->structure->hasStructure('default')) {
            return 'default';
        }

        return $this->structure->hasMultipleStructures() ? null : 'default';
    }

    private function resolveConnectionReference(Expr $expr, Scope $scope): string
    {
        $root = $expr instanceof MethodCall ? $expr->var : $expr;
        while ($root instanceof MethodCall) {
            $root = $root->var;
        }

        if ($root instanceof PropertyFetch && $root->name instanceof Identifier) {
            $classReflection = $scope->getClassReflection();
            if ($classReflection !== null) {
                return $classReflection->getName() . '::$' . $root->name->toString();
            }
        }

        return '<unknown Explorer property>';
    }

    private function unknownTableError(string $table, string $connectionReference): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            "Unknown table '%s' for Explorer property '%s'.",
            $table,
            $connectionReference,
        ))
            ->tip(sprintf(
                "Check netteDatabaseSelectionConnectionMap for Explorer property '%s'.",
                $connectionReference,
            ))
            ->identifier('efabrica.netteDatabaseSelectionWriteUnknownTable')
            ->build();
    }

    private function isNullExpression(Expr $expr): bool
    {
        return $expr instanceof ConstFetch && strtolower($expr->name->toString()) === 'null';
    }

    private function isCompatible(string $databaseType, Type $valueType): bool
    {
        if ($databaseType === 'string' || $databaseType === 'bin') {
            return (new StringType())->isSuperTypeOf($valueType)->yes();
        }
        if ($databaseType === 'int') {
            return (new IntegerType())->isSuperTypeOf($valueType)->yes();
        }
        if ($databaseType === 'float' || $databaseType === 'decimal') {
            return (new UnionType([new IntegerType(), new FloatType()]))->isSuperTypeOf($valueType)->yes();
        }
        if ($databaseType === 'bool') {
            if ($this->allowBooleanIntegers && $this->isBooleanIntegerType($valueType)) {
                return true;
            }
            return (new BooleanType())->isSuperTypeOf($valueType)->yes();
        }
        if ($databaseType === 'date' || $databaseType === 'datetime' || $databaseType === 'time') {
            return (new ObjectType('DateTimeInterface'))->isSuperTypeOf($valueType)->yes()
                || (new StringType())->isSuperTypeOf($valueType)->yes();
        }

        return true;
    }

    private function isBooleanIntegerType(Type $valueType): bool
    {
        $finiteTypes = $valueType->getFiniteTypes();
        if ($finiteTypes === []) {
            return false;
        }

        foreach ($finiteTypes as $finiteType) {
            if (!$finiteType instanceof ConstantIntegerType || !in_array($finiteType->getValue(), [0, 1], true)) {
                return false;
            }
        }

        return true;
    }
}
