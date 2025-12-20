# Affiliate Link Injector - Test Suite

Comprehensive PHPUnit test suite for the Affiliate Link Injector plugin.

## Requirements

- PHP 8.0+
- PHPUnit 9.x
- Composer (optional, for installing PHPUnit)

## Installation

Install PHPUnit via Composer:

```bash
composer require --dev phpunit/phpunit ^9.0
```

Or download PHPUnit PHAR:

```bash
wget https://phar.phpunit.de/phpunit-9.phar
chmod +x phpunit-9.phar
```

## Running Tests

### Run all tests

```bash
vendor/bin/phpunit
# or with PHAR
php phpunit-9.phar
```

### Run specific test suite

```bash
# Unit tests only
vendor/bin/phpunit --testsuite unit

# Integration tests only
vendor/bin/phpunit --testsuite integration
```

### Run specific test file

```bash
vendor/bin/phpunit tests/unit/RuleTest.php
vendor/bin/phpunit tests/unit/StorageTest.php
vendor/bin/phpunit tests/unit/ProcessorTest.php
vendor/bin/phpunit tests/integration/HooksTest.php
```

### Run specific test method

```bash
vendor/bin/phpunit --filter test_domain_sanitization tests/unit/RuleTest.php
```

### Generate code coverage report

```bash
vendor/bin/phpunit --coverage-html coverage/
```

Then open `coverage/index.html` in your browser.

## Test Structure

```
tests/
├── bootstrap.php                # Test bootstrap and WordPress mocks
├── unit/                        # Unit tests (isolated, no dependencies)
│   ├── RuleTest.php            # Tests for Rule data model
│   ├── StorageTest.php         # Tests for Storage persistence layer
│   └── ProcessorTest.php       # Tests for Processor link engine
└── integration/                 # Integration tests (component interaction)
    └── HooksTest.php           # Tests for Hooks registration system
```

## Test Coverage

### RuleTest.php (68 tests)
- Constructor with minimal/complete data
- Domain sanitization (8 test cases)
- Query params sanitization
- Path sanitization
- Format validation
- Getter type validation
- to_array() serialization
- with() immutability pattern
- Validation logic (6 test cases)

### StorageTest.php (25 tests)
- CRUD operations (create, read, update, delete)
- Rule filtering (enabled/disabled)
- Import/export with merge and replace modes
- Settings management
- Rule toggling
- Helper methods

### ProcessorTest.php (30 tests)
- Content processing with no links/rules/matches
- Path-based affiliate injection
- Query-based affiliate injection
- Duplicate detection
- Fragment preservation
- Query string preservation
- Excluded paths
- Subdomain matching (enabled/disabled)
- Relative URL skipping
- Multiple rules
- Complex HTML processing
- Edge cases (ports, trailing slashes, root domains)

### HooksTest.php (10 tests)
- Hook registration
- Content filtering methods
- Loop prevention (is_processing flag)
- Output buffer management
- WordPress integration points

## Key Testing Patterns

### Data Providers

Used for testing multiple scenarios with the same test logic:

```php
/**
 * @dataProvider domain_sanitization_provider
 */
public function test_domain_sanitization(string $input, string $expected): void {
    // Test implementation
}
```

### Setup/Teardown

Each test class uses `setUp()` to reset state:

```php
protected function setUp(): void {
    global $wp_test_options;
    $wp_test_options = []; // Reset WordPress options
    $this->storage = new Storage();
}
```

### WordPress Function Mocks

The bootstrap file provides minimal WordPress function mocks for unit testing without a full WordPress installation.

## Continuous Integration

Example GitHub Actions workflow:

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest

    steps:
    - uses: actions/checkout@v2

    - name: Setup PHP
      uses: shivammathur/setup-php@v2
      with:
        php-version: '8.0'

    - name: Install dependencies
      run: composer install

    - name: Run tests
      run: vendor/bin/phpunit
```

## Writing New Tests

### Test Naming Convention

- Test methods: `test_what_it_does_expected_behavior()`
- Test classes: `{ClassName}Test`

### Assertions

Common assertions used:
- `assertEquals()` - Value equality
- `assertInstanceOf()` - Type checking
- `assertArrayHasKey()` - Array structure
- `assertStringContainsString()` - String content
- `assertTrue()` / `assertFalse()` - Boolean values
- `assertEmpty()` / `assertNotEmpty()` - Collection checks

### Example Test

```php
public function test_save_rule_creates_new(): void {
    $rule = new Rule([
        'domain' => 'example.com',
        'format' => 'path',
        'affiliate_path' => 'ref/95',
    ]);

    $result = $this->storage->save_rule($rule);

    $this->assertTrue($result);
    $this->assertCount(1, $this->storage->get_all_rules());
}
```

## Troubleshooting

### "Class not found" errors

Ensure the autoloader is working:
```bash
composer dump-autoload
```

### WordPress function mocks not working

Check that `tests/bootstrap.php` is being loaded via `phpunit.xml`:
```xml
<phpunit bootstrap="tests/bootstrap.php">
```

### Tests passing locally but failing in CI

Ensure PHP version consistency between local and CI environments.

## Resources

- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [PHP Testing Best Practices](https://github.com/jupeter/clean-code-php#testing)
- [WordPress Plugin Testing](https://developer.wordpress.org/plugins/testing/)
