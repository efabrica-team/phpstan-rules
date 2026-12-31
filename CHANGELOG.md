# Change Log

## [Unreleased][unreleased]

### Added
- Nette database selection where rule
- Nette database insert/update rule

### Removed
- Drop support for PHP < 8.3

## [0.9.0] - 2026-10-07
### Added
- Performance rule for Nette\Database\Table\Selection::fetch
- Performance rule for checking calls in conditions
- Performance rule for not use count($array) in conditions
- Rule to Enforce arrow function when it contains only single return expression

### Changed
- Support for PHPStan 2 and php-parser 5 (error identifiers, NodeConnectingVisitor for parent node attribute, ReflectionProvider instead of runtime reflection)
- Dev dependencies: nikic/php-parser ^5.0, efabrica/php-extensions-finder ^0.8

## [0.8.1] - 2026-01-27
### Changed
- Turn off Neon DI attribute Inject check by default

## [0.8.0] - 2026-01-26
### Added
- Support for Neon DI attribute Inject
- Set PHP 8.1 as minimum version

## [0.7.6] - 2025-10-17
### Added
- Support for PHP 8.4

## [0.7.5] - 2025-05-20
### Fixed
- Named parameters in unused schema properties

## [0.7.4] - 2025-03-03
### Fixed
- Searching Schema definition

## [0.7.3] - 2025-02-23
### Fixed
- Removed ext-random from composer.json

## [0.7.2] - 2025-02-23
### Added
- Unused schema properties

## [0.7.1] - 2024-02-27
### Fixed
- Support for PHP 8.3

## [0.7.0] - 2023-11-07
### Added
- Possibility to allow using some defined patterns with translated strings concatenation
- Support for PHP 8.3

### Fixed
- Check function call in loop only if it is re-assign of variable 

## [0.6.0] - 2023-09-22
### Added
- Added performance rule to disable function calls (array_merge, array_merge_recursive) in loops
- Added disabled concatenation with translated strings rule

## [0.5.0] - 2023-03-29
### Added
- Added rule for checking required parameters in method calls
- Added forbidden constructor parameters types rule

## [0.4.2] - 2023-01-11
### Fixed
- Fixed PHP constraint in composer.json

## [0.4.1] - 2022-12-06
### Fixed
- Better error message for `DisableMethodCallInContextRule`

## [0.4.0] - 2022-11-18
### Changed
- Parameter option name for `GuzzleClientCallWithoutOptionRule` changed to array option names 

### Added
- Rule for check calling method in some context (`DisableMethodCallInContextRule`)

## [0.3.0] - 2022-08-17
### Changed
- `GuzzleClientCallWithoutOptionRule` Changed node to MethodCall

### Added
- Support for options retrieved from method with typehints

## [0.2.0] - 2022-08-12
### Changed
- `GuzzleClientWithoutTimeoutOptionRule` changed to generic `GuzzleClientCallWithoutOptionRule` 

### Added
- Support for PHP 8.2

## [0.1.0] - 2022-08-09
### Added
- Rule for checking timeout options in Guzzle Client
- Rule for checking input params in Tomaj Nette API console
- Rule for checking trait context 
- Phpstorm meta dynamic return types

[unreleased]: https://github.com/efabrica-team/phpstan-rules/compare/0.9.0...HEAD
[0.9.0]: https://github.com/efabrica-team/phpstan-rules/compare/0.8.1...0.9.0
[0.8.1]: https://github.com/efabrica-team/phpstan-rules/compare/0.8.0...0.8.1
[0.8.0]: https://github.com/efabrica-team/phpstan-rules/compare/0.7.6...0.8.0
[0.7.6]: https://github.com/efabrica-team/phpstan-rules/compare/0.7.5...0.7.6
[0.7.5]: https://github.com/efabrica-team/phpstan-rules/compare/0.7.4...0.7.5
[0.7.4]: https://github.com/efabrica-team/phpstan-rules/compare/0.7.3...0.7.4
[0.7.3]: https://github.com/efabrica-team/phpstan-rules/compare/0.7.2...0.7.3
[0.7.2]: https://github.com/efabrica-team/phpstan-rules/compare/0.7.1...0.7.2
[0.7.1]: https://github.com/efabrica-team/phpstan-rules/compare/0.7.0...0.7.1
[0.7.0]: https://github.com/efabrica-team/phpstan-rules/compare/0.6.0...0.7.0
[0.6.0]: https://github.com/efabrica-team/phpstan-rules/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/efabrica-team/phpstan-rules/compare/0.4.2...0.5.0
[0.4.2]: https://github.com/efabrica-team/phpstan-rules/compare/0.4.1...0.4.2
[0.4.1]: https://github.com/efabrica-team/phpstan-rules/compare/0.4.0...0.4.1
[0.4.0]: https://github.com/efabrica-team/phpstan-rules/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/efabrica-team/phpstan-rules/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/efabrica-team/phpstan-rules/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/efabrica-team/phpstan-rules/compare/324b03236bdd7e9c44520cf1f4b9c7265a182e6c...0.1.0
