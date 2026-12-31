# eFabrica PHPStan extension

Extension for PHPStan is providing several services and rules to help find bugs in your applications.

[![PHP unit](https://github.com/efabrica-team/phpstan-rules/workflows/PHPunit/badge.svg)](https://github.com/efabrica-team/phpstan-rules/actions?query=workflow%3APHPunit)
[![PHPStan level](https://img.shields.io/badge/PHPStan-level:%20max-brightgreen.svg)](https://github.com/efabrica-team/phpstan-rules/actions?query=workflow%3A"PHP+static+analysis")
[![PHP static analysis](https://github.com/efabrica-team/phpstan-rules/workflows/PHP%20static%20analysis/badge.svg)](https://github.com/efabrica-team/phpstan-rules/actions?query=workflow%3A"PHP+static+analysis")
[![Latest Stable Version](https://img.shields.io/packagist/v/efabrica/phpstan-rules.svg)](https://packagist.org/packages/efabrica/phpstan-rules)
[![Total Downloads](https://img.shields.io/packagist/dt/efabrica/phpstan-rules.svg?style=flat-square)](https://packagist.org/packages/efabrica/phpstan-rules)

## Installation

To use this extension, require it in [Composer](https://getcomposer.org/):

```
composer require --dev efabrica/phpstan-rules
```

## Setup

This extension adds several rules. You can use them all by including these files in your `phpstan.neon`:
```neon
includes:
    - vendor/efabrica/phpstan-rules/extension.neon
    - vendor/efabrica/phpstan-rules/rules.neon
```

Or include just:
```neon
includes:
    - vendor/efabrica/phpstan-rules/extension.neon
```
and pick rules you want to use

### Guzzle - ClientCallWithoutOptionRule
Finds all calls of GuzzleHttp\Client methods without some option e.g. timeout, connect_timeout

```neon
services:
    -
        factory: Efabrica\PHPStanRules\Rule\Guzzle\ClientCallWithoutOptionRule(['timeout', 'connect_timeout'])
        tags:
            - phpstan.rules.rule
```

```php
use GuzzleHttp\Client;

$guzzleClient = new Client();
$guzzleClient->request('GET', 'https://example.com/api/url');
```
:x:

```php
use GuzzleHttp\Client;

$guzzleClient = new Client();
$guzzleClient->request('GET', 'https://example.com/api/url', ['timeout' => 3, 'connect_timeout' => 1]);
```
:+1:

### Tomaj/Nette API - InputParamNameRule
Checks if names of all input parameters. Every name has to contain only alphanumeric characters and `_`
```neon
services:  
    -
        factory: Efabrica\PHPStanRules\Rule\Tomaj\NetteApi\InputParamNameRule
        tags:
            - phpstan.rules.rule
```

```php
use Tomaj\NetteApi\Handlers\BaseHandler;

final class SomeHandler extends BaseHandler
{
    public function params(): array
    {
        return [
            new GetInputParam('my-name')
        ];
    }
}
```
:x:

```php
use Tomaj\NetteApi\Handlers\BaseHandler;

final class SomeHandler extends BaseHandler
{
    public function params(): array
    {
        return [
            new GetInputParam('my_name')
        ];
    }
}
```
:+1:

### Check trait context - TraitContextRule
Checks if traits are used only in context of classes specified in them via comment `@context {Type}`
```neon
services:  
    -
        factory: Efabrica\PHPStanRules\Rule\General\TraitContextRule
        tags:
            - phpstan.rules.rule
```

```php
/**
 * @context MyInterface
 */
trait MyTrait
{

}

final class SomeClass
{
    use MyTrait;
}
```
:x:

```php
/**
 * @context MyInterface
 */
trait MyTrait
{

}

final class SomeClass implements MyInterface
{
    use MyTrait;
}
```
:+1:

### Check calling method in object method
Checks if some method is not used in disabled context - specific method of object.

```neon
parameters:
    disabledMethodCalls:
        -
            context: 'WithCallInterface::checkedMethod'
            disabled: 'ClassWithDisabledMethod::disabledMethod'

services:
    -
        factory: Efabrica\PHPStanRules\Rule\General\DisableMethodCallInContextRule(%disabledMethodCalls%)
        tags:
            - phpstan.rules.rule
```

```php
class ClassWithDisabledMethod implements WithDisabledMethodInterface
{
    public function disabledMethod() {} // this method shouldn't be called in WithCallInterface::checkedMethod
}
```

```php
final class SomeClass implements WithCallInterface
{
    public function checkedMethod(): array
    {
        return [(new ClassWithDisabledMethod)->disabledMethod()]
    }
}
```
:x:

```php
final class SomeClass implements WithCallInterface
{
    public function checkedMethod(): array
    {
        return [(new ClassWithDisabledMethod)]
    }
}
```
:+1:

### Check calling method with required parameters
Checks if some method is called with all required parameters with corresponding types.

```neon
parameters:
    requiredParametersInMethodCalls:
        -
            context: 'SomeClass::someMethod'
            parameters:
                -
                    name: someParameter
                    type: string
                    tip: 'Always use parameter someParameter as string because...'

services:
    -
        factory: Efabrica\PHPStanRules\Rule\General\RequiredParametersInMethodCallRule(%requiredParametersInMethodCalls%)
        tags:
            - phpstan.rules.rule
```

```php
class SomeClass
{
    public function someMethod(?string $someParameter = null): void
    {
        // this method should be called with string value of $someParameter
    }
}
```

```php
class Foo
{
    public function bar(SomeClass $someClass)
    {
        $someClass->someMethod();
    }
}
```
:x:

```php
class Foo
{
    public function bar(SomeClass $someClass)
    {
        $someClass->someMethod('baz');
    }
}
```
:+1:

### Do not concatenate translated strings
Every language has its own word order in sentences, we can't use e.g. variables at the same place for all languages. There are mechanisms in translate libraries e.g. symfony/translator - we can use placeholders like %name% etc.
This rule checks if you use translated messages and then concat them with some other strings.

```neon
parameters:
    translateCalls:
        - iAmTranslateFunction
        - Efabrica\PHPStanRules\Tests\Rule\General\DisabledConcatenationWithTranslatedStringsRule\Source\TranslatorInterface::iAmTranslateMethod
        - Efabrica\PHPStanRules\Tests\Rule\General\DisabledConcatenationWithTranslatedStringsRule\Source\TranslatorInterface::iAmTranslateStaticMethod
    allowedTranslateConcatenationPatterns:
        - '[\s]*<.*?>[\s]*<\/.*?>[\s]*'
        - '[\s]*This is allowed text[\s]*'
        - '[\s]*\#[0-9]+[\s]*'

services:
    -
        factory: Efabrica\PHPStanRules\Rule\General\DisabledConcatenationWithTranslatedStringsRule(%translateCalls%)
        tags:
            - phpstan.rules.rule
```

```php
$message = 'Hello';
$name = 'Mark';
echo $translator->iAmTranslateMethod($message) . ' ' . $name;
```

:x:

```php
$message = 'Hello %name%';
$name = 'Mark';
echo $translator->iAmTranslateMethod($message, ['name' => $name];
```
:+1:

### Forbidden constructor parameters types
This rule checks if constructor contains forbidden parameter types.

```neon
parameters:
    forbiddenConstructorParametersTypes:
        -
            context: 'SomeClass'
            forbiddenTypes:
                -
                    type: ForbiddenType
                    tip: 'ForbiddenType is not allowed, use NotForbiddenType instead'

services:
    -
        factory: Efabrica\PHPStanRules\Rule\General\ForbiddenConstructorParametersTypesRule(%forbiddenConstructorParametersTypes%)
        tags:
            - phpstan.rules.rule
```

```php
class SomeClass
{

}

class ForbiddenType
{

}

class NotForbiddenType
{

}
```

```php
class Foo extends SomeClass
{
    public function __construct(ForbiddenType $type)
    {
    
    }
}
```
:x:

```php
class Foo extends SomeClass
{
    public function __construct(NotForbiddenType $type)
    {
    
    }
}
```
:+1:

### Enforce arrow function
Checks closures and reports those that only contain a single return expression, because they can be replaced with `fn`.
This rule is optional and is not enabled by default in `rules.neon`.

```neon
services:
    -
        factory: Efabrica\PHPStanRules\Rule\General\EnforceArrowFunctionRule
        tags:
            - phpstan.rules.rule
```

```php
$doubled = array_map(function (int $number): int {
    return $number * 2;
}, $numbers);
```
:x:

```php
$doubled = array_map(fn (int $number): int => $number * 2, $numbers);
```
:+1:

### Performance - DisabledCallsInLoopsRule
Some functions are not recommended to be called in loops. For example array_merge.

```neon
services:
    -
        factory: Efabrica\PHPStanRules\Rule\Performance\DisabledCallsInLoopsRule
        tags:
            - phpstan.rules.rule
```

```php
$result = [];
for ($i = 0; $i < 100; $i++) {
    $result = array_merge($result, $data[$i]);
}

```
:x:

```php
$result = array_merge([], ...$data);
```
:+1:

### Performance - UseNetteDatabaseSelectionFetchTogetherWithLimitRule
Nette\Database\Table\Selection::fetch() should be used with limit(1) to avoid loading more rows than needed.

```neon
services:
    -
        factory: Efabrica\PHPStanRules\Rule\Performance\UseNetteDatabaseSelectionFetchTogetherWithLimitRule
        tags:
            - phpstan.rules.rule
```

```php
return $selection->where(['category_id' => 1])->fetch();
```
:x:

```php
return $selection->where(['category_id' => 1])->limit(1)->fetch();
```
:+1:

### Check calls in conditions
This rule checks if there are some (slow) calls (function call, method call, static method call) in if conditions before other expressions.
There can be set list of slow calls in parameters. If not set, all calls are considered slower than other expressions.

```neon
parameters:
    conditionSlowCalls:
        - 'file_*'            # all functions starting with file_
        - 'Foo\Bar\Baz->foo'  # method foo called on object of type Foo\Bar\Baz
        - 'Foo\Bar\Baz::bar'  # static method bar from Foo\Bar\Baz
```

```php
class SomeClass
{
    public function doSomething(bool $someOption): void
    {
        if (file_exists($someFile) && $someOption) {
            // do something
        }
    }
}
```
:x:

```php
class SomeClass
{
    public function doSomething(bool $someOption): void
    {
        if ($someOption && file_exists($someFile)) {
            // do something
        }
    }
}
```
:+1:

### Performance - UseArrayComparisonInsteadOfCountInConditionRule
This rule checks if `count($array)` is used in `if` / `elseif` conditions for empty/non-empty checks and recommends array comparison with `[]`.

```neon
services:
    -
        factory: Efabrica\PHPStanRules\Rule\Performance\UseArrayComparisonInsteadOfCountInConditionRule
        tags:
            - phpstan.rules.rule
```

```php
if (count($items) > 0) {
    // ...
}
```
:x:

```php
if ($items !== []) {
    // ...
}
```
:+1:

### Nette DI - PresenterInjectedPropertiesExtension
Will not report uninitialized properties with `@Inject` or `#[Inject]` attribute.

```neon
services:
    -
        class: Efabrica\PHPStanRules\Rule\Nette\PresenterInjectedPropertiesExtension
        tags:
            - phpstan.properties.readWriteExtension
```

```php
class InjectPresenter
{
    /** @var SomeInjectedClass @inject */
    public SomeInjectedClass $someService;
    ...
    
    #[Inject]
    public OtherInjectedClass $otherService;
    ...
```

### Nette Database - Selection where value types

The rule checks values passed to `Nette\Database\Table\Selection::where()` against
the column types returned by Nette Database's structure reflection. Connect the
rule to database structure metadata:

```neon
parameters:
    netteDatabaseStructures:
        default:
            users:
                -
                    name: id
                    nativetype: INT
                    nullable: false
    netteDatabaseAllowBooleanIntegers: false
```

The values are structure metadata, not `Explorer` services. In normal projects
they should be generated dynamically from the application's Nette container;
the example above only shows the expected shape. Index usage checks are
intentionally not part of this rule yet.

For MySQL schemas, `TINYINT(1)` is normalized to `bool`. MySQL does not have a
native boolean storage type, and `TINYINT(1)` is commonly used for application
boolean values:

```php
$this->database->table('frontend_users')->insert(['is_active' => true]);
```
:+1:

If the application intentionally uses the numeric MySQL representation, enable
`netteDatabaseAllowBooleanIntegers`:

```neon
parameters:
    netteDatabaseAllowBooleanIntegers: true
```

With this option enabled, only known integer values `0` and `1` are accepted as
boolean values. An arbitrary `int` variable is still rejected, because its value
is not statically known to be a valid boolean representation.

Values with type `mixed` are checked only when PHPStan has mixed checks enabled
(`checkExplicitMixed` or `checkImplicitMixed`). This keeps the rule aligned with
the selected PHPStan level; for example, the default level 8 configuration does
not report the mixed value, while level 9 enables `checkExplicitMixed`.

For example, with `users.id` defined as `INT`, this code is reported:

```php
$this->database->table('users')->where('id = ?', '1');
```
:x:

The scalar value must have the column type:

```php
$this->database->table('users')->where('id = ?', 1);
```
:+1:

An array is supported by Nette Database as an `IN` condition, but every item
must have the column type:

```php
$this->database->table('users')->where('id', [1, '2']);
```
:x:

```php
$this->database->table('users')->where('id', [1, 2, 3]);
```
:+1:

Nullable columns accept `NULL`, while non-nullable columns do not:

```php
$this->database->table('users')->where(['required_text' => null]);
```
:x:

```php
$this->database->table('users')->where(['nullable_text' => null]);
$this->database->table('users')->where(['nullable_text !=' => null]);
```
:+1:

Raw conditions containing `IS NULL` are checked as well. This is valid when
`start_at` is nullable:

```php
$this->database->table('users')
    ->where('start_at > now() OR start_at IS NULL');
```
:+1:

The rule also reports unknown columns and tables, including the Explorer
property used for the query:

```php
$this->database->table('users')->where('unknown_column', 1);
$this->database->table('accounts')->wherePrimary($id);
```
:x:

```php
$this->database->table('users')->where('id', $id);
$this->database->table('users')->wherePrimary($id);
```
:+1:

### Nette Database - Selection insert/update value types

The rule checks values passed to `Selection::insert()` and
`Selection::update()` against the same Nette Database structure metadata used
by the `where()` rule. It reports unknown tables and columns, incompatible
value types and `NULL` assigned to non-nullable columns.

With `users.id` defined as `INT`, this code is reported:

```php
$this->database->table('users')->insert(['id' => '1']);
$this->database->table('users')->update(['id' => '1']);
```
:x:

```php
$this->database->table('users')->insert(['id' => 1]);
$this->database->table('users')->update(['id' => 1]);
```
:+1:

The rule also checks every value in the data array and nullable columns:

```php
$this->database->table('users')->insert(['name' => 123]);
$this->database->table('users')->insert(['required_text' => null]);
```
:x:

```php
$this->database->table('users')->insert(['name' => 'Alice']);
$this->database->table('users')->insert(['nullable_text' => null]);
```
:+1:

A nullable union such as `string|null` is also accepted for a nullable column;
the non-null part is still checked against the database type:

```php
function save(?string $note): void
{
    $this->database->table('users')->insert(['nullable_text' => $note]);
}
```
:+1:

Unknown columns and tables are reported as well:

```php
$this->database->table('users')->update(['unknown_column' => 1]);
$this->database->table('accounts')->insert(['id' => 1]);
```
:x:

The rule intentionally does not require every table column to be present in an
`insert()` call, because the database may provide a default value or an
autoincrement value.

For applications with multiple Explorer services, configure named structures and
map the Explorer variable/property name used in the source code:

```neon
parameters:
    netteDatabaseStructures:
        default: <generated default structure>
        application1: <generated application1 structure>
        application2: <generated application2 structure>
    netteDatabaseSelectionConnectionMap:
        App\\Repository\\SomeRepository::$application1Explorer: application1
        App\\Repository\\SomeRepository::$application2Explorer: application2
```

The mapping is applied to calls such as
`$this->application1Explorer->table('users')->where(...)`.

#### Example with multiple Nette Database connections

The dynamic loader may use the application's `.context` or `.explorer`
services internally to generate these metadata arrays. Those runtime services
are never passed to the PHPStan rule.

```neon
includes:
    - vendor/efabrica/phpstan-rules/extension.neon
    - vendor/efabrica/phpstan-rules/rules.neon

parameters:
    netteDatabaseStructures:
        default: <generated default structure>
        application1: <generated application1 structure>
        application2: <generated application2 structure>

    netteDatabaseSelectionConnectionMap:
        App\\Repository\\SomeRepository::$defaultExplorer: default
        App\\Repository\\SomeRepository::$application1Explorer: application1
        App\\Repository\\SomeRepository::$application2Explorer: application2
```

The keys in `netteDatabaseSelectionConnectionMap` are fully qualified PHP class
names and property names, not Nette service names. For example, with this code:

```php
final class SomeRepository
{
    public function __construct(
        private Explorer $defaultExplorer,
        private Explorer $application1Explorer,
    ) {
    }

    public function find(int $id): void
    {
        $this->defaultExplorer->table('users')->where('id = ?', $id);
        $this->application1Explorer->table('users')->where('id = ?', $id);
    }
}
```

the map selects `application1` for `$this->application1Explorer`.

PHPStan cannot infer this routing from the DI container. The connection map is
static routing metadata connecting a PHP property to an entry in
`netteDatabaseStructures`. If an application has one structure, the map can be
omitted. With multiple structures, an unmapped property uses the `default`
structure; the map only needs to contain exceptions. A mapping to a
non-existent structure reports
`efabrica.netteDatabaseSelectionMissingStructure`. If multiple structures are
configured without a `default` structure, an unmapped property reports
`efabrica.netteDatabaseSelectionMissingConnectionMapping`.

#### Dynamic database configuration

For an application-specific setup, copy the example
`examples/phpstan-database.php` to
the application root and include it from PHPStan:

```neon
includes:
    - phpstan-database.php
```

The example loads `app/bootstrap.php`, finds the `Explorer` services through
`findByType(Explorer::class)`, reads their structure metadata, and returns it as
`netteDatabaseStructures`. It also converts the configured property-to-service
references into `netteDatabaseSelectionConnectionMap`.

The container exposes service IDs, but it does not expose which service was
injected into a particular PHP property. Therefore the example contains a small
`$explorerProperties` list that must be adjusted for the application. It uses
service IDs only as the input and emits the connection names used by the
generated structures; the PHPStan map keys remain `FQCN::$property`.
