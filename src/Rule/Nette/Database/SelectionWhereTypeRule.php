<?php

declare(strict_types=1);

namespace Efabrica\PHPStanRules\Rule\Nette\Database;

use Efabrica\PHPStanRules\Resolver\NameResolver;
use Nette\Database\Table\Selection;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\BooleanType;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\UnionType;
use PHPStan\Type\VerbosityLevel;
use function array_filter;
use function array_slice;
use function array_values;
use function count;
use function in_array;
use function is_string;
use function preg_match;
use function preg_match_all;
use function sprintf;
use function strtolower;
use function trim;

/** @implements Rule<MethodCall> */
final class SelectionWhereTypeRule implements Rule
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
        if ($methodName !== 'where' && $methodName !== 'wherePrimary') {
            return [];
        }
        if (!(new ObjectType(Selection::class))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        $table = $this->resolveTable($node->var);
        if ($table === null || $node->getArgs() === []) {
            return [];
        }

        $errors = [];
        $connection = $this->resolveConnection($node->var, $scope);
        $connectionReference = $this->resolveConnectionReference($node->var, $scope);
        if ($connection === null) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                "Unable to determine the database structure for '%s'. Configure netteDatabaseSelectionConnectionMap.",
                $connectionReference,
            ))
                ->identifier('efabrica.netteDatabaseSelectionMissingConnectionMapping')
                ->build();
            return $errors;
        }
        if (!$this->structure->hasStructure($connection)) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                "Database structure '%s' configured for '%s' was not found.",
                $connection,
                $connectionReference,
            ))
                ->identifier('efabrica.netteDatabaseSelectionMissingStructure')
                ->build();
            return $errors;
        }
        if (!$this->structure->hasTable($table, $connection)) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                "Unknown table '%s' for Explorer property '%s'.",
                $table,
                $connectionReference,
            ))
                ->tip(sprintf(
                    "Check netteDatabaseSelectionConnectionMap for Explorer property '%s'.",
                    $connectionReference,
                ))
                ->identifier('efabrica.netteDatabaseSelectionWhereUnknownTable')
                ->build();
            return $errors;
        }

        $checks = $methodName === 'wherePrimary'
            ? $this->extractPrimaryChecks($table, $node->getArgs(), $connection)
            : $this->extractChecks($node->getArgs());
        foreach ($checks as [$column, $value, $requiresNullable]) {
            if (!$this->structure->hasColumn($table, $column, $connection)) {
                $errors[] = RuleErrorBuilder::message(sprintf("Unknown column '%s.%s'.", $table, $column))
                    ->identifier('efabrica.netteDatabaseSelectionWhereUnknownColumn')
                    ->build();
                continue;
            }

            if ($requiresNullable) {
                if ($this->structure->getColumnNullable($table, $column, $connection) === false) {
                    $errors[] = RuleErrorBuilder::message(sprintf(
                        "Column '%s.%s' is not nullable, but NULL is used in the condition.",
                        $table,
                        $column,
                    ))
                        ->identifier('efabrica.netteDatabaseSelectionWhereNullOnNonNullable')
                        ->build();
                }
                continue;
            }

            $databaseType = $this->structure->getColumnType($table, $column, $connection);
            $valueType = $scope->getType($value);
            if ($valueType instanceof MixedType && !$this->checkExplicitMixed && !$this->checkImplicitMixed) {
                continue;
            }
            if (TypeCombinator::containsNull($valueType)) {
                if ($this->structure->getColumnNullable($table, $column, $connection) === false) {
                    $errors[] = RuleErrorBuilder::message(sprintf(
                        "Column '%s.%s' is not nullable, but NULL is used in the condition.",
                        $table,
                        $column,
                    ))
                        ->identifier('efabrica.netteDatabaseSelectionWhereNullOnNonNullable')
                        ->build();
                }
                $valueType = TypeCombinator::removeNull($valueType);
            }
            if ($databaseType === null || $this->isCompatible($databaseType, $valueType)) {
                continue;
            }

            $expectedType = $valueType->isArray()->yes() ? $databaseType . '[]' : $databaseType;

            $errors[] = RuleErrorBuilder::message(sprintf(
                "Column '%s.%s' expects %s, %s given.",
                $table,
                $column,
                $expectedType,
                $valueType->describe(VerbosityLevel::typeOnly()),
            ))
                ->identifier('efabrica.netteDatabaseSelectionWhereType')
                ->build();
        }

        return $errors;
    }

    /**
     * @param array<int|string, Arg> $args
     * @return list<array{string, Expr, bool}>
     */
    private function extractPrimaryChecks(string $table, array $args, ?string $connection): array
    {
        $primaryKey = $this->structure->getPrimaryKey($table, $connection);
        $value = $args[0]->value ?? null;
        if ($primaryKey === null || !$value instanceof Expr) {
            return [];
        }

        if (is_string($primaryKey)) {
            return [[$primaryKey, $value, false]];
        }

        if (!$value instanceof Array_) {
            return [];
        }

        $checks = [];
        foreach ($value->items as $index => $item) {
            if (!isset($primaryKey[$index])) {
                continue;
            }
            $checks[] = [$primaryKey[$index], $item->value, false];
        }

        return $checks;
    }

    /**
     * @param array<int|string, Arg> $args
     * @return list<array{string, Expr, bool}>
     */
    private function extractChecks(array $args): array
    {
        $condition = $args[0]->value;
        if ($condition instanceof Array_) {
            $checks = [];
            foreach ($condition->items as $item) {
                if (!$item->key instanceof String_) {
                    continue;
                }
                $column = $this->columnFromCondition($item->key->value);
                if ($column !== null) {
                    $checks[] = [$column, $item->value, $this->isNullExpression($item->value)];
                }
            }
            return $checks;
        }

        if (!$condition instanceof String_) {
            return [];
        }

        $checks = [];
        if (preg_match_all(
            '/(?:[A-Za-z_][A-Za-z0-9_]*\.)?([A-Za-z_][A-Za-z0-9_]*)\s+IS\s+(?:NOT\s+)?NULL/i',
            $condition->value,
            $matches,
        ) > 0) {
            foreach ($matches[1] as $column) {
                $checks[] = [$column, new ConstFetch(new Name('null')), true];
            }
        }

        if (count($args) === 1) {
            return $checks;
        }

        $column = $this->columnFromCondition($condition->value);
        $values = array_values(array_filter(array_slice($args, 1), static fn (Arg $arg): bool => !$arg->unpack));
        if ($column !== null && isset($values[0])) {
            $checks[] = [$column, $values[0]->value, $this->isNullExpression($values[0]->value)];
        }
        return $checks;
    }

    private function isNullExpression(Expr $expr): bool
    {
        return $expr instanceof ConstFetch && strtolower($expr->name->toString()) === 'null';
    }

    private function columnFromCondition(?string $condition): ?string
    {
        if ($condition === null || preg_match(
            '/^\s*(?:[A-Za-z_][A-Za-z0-9_]*\.)?([A-Za-z_][A-Za-z0-9_]*)\s*(?:=|<>|!=|<=|>=|<|>|LIKE|IN|IS)?/i',
            trim($condition),
            $matches,
        ) !== 1) {
            return null;
        }

        return $matches[1];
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

    private function resolveConnection(Expr $expr, Scope $scope): ?string
    {
        if (!$expr instanceof MethodCall) {
            return null;
        }

        $key = $this->resolveConnectionReference($expr, $scope);
        if (isset($this->connectionMap[$key])) {
            return $this->connectionMap[$key];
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

    private function isCompatible(string $databaseType, Type $valueType): bool
    {
        // NetteDatabase expands array values passed to where() into an IN
        // condition, so compare the database type with the array item type.
        if ($valueType->isArray()->yes()) {
            return $this->isCompatible($databaseType, $valueType->getIterableValueType());
        }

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
