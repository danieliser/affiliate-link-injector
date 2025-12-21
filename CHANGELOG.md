# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.3] - 2025-12-21

### Fixed

- Corrected GitHub Plugin URI to match actual repository location (danieliser/affiliate-link-injector)

## [1.0.2] - 2025-12-21

### Changed

- All hook callbacks now use defensive typing for WordPress ecosystem compatibility
- Parameter types are loosely defined to handle third-party filter variations
- Internal validation ensures type safety while accepting varied input types

## [1.0.1] - 2025-12-21

### Fixed

- Bricks Builder integration now handles null post context for headers/footers

## [1.0.0] - 2025-12-20

### Added

- Initial release of Affiliate Link Injector
- Rule-based affiliate link injection system
  - Define rules by target domain, paths, and query parameters
  - Support for multiple rules with priority ordering
  - Enable/disable individual rules
- Content processing across multiple WordPress contexts
  - Gutenberg block content
  - Bricks Builder content
  - Classic editor content
  - Widget content
  - Comment content
  - REST API responses
  - Excerpt content
- Modern React-based admin interface
  - Rule management with inline editing
  - Real-time validation
  - Drag-and-drop rule reordering
- REST API for programmatic rule management
  - CRUD operations for rules
  - Settings management endpoints
  - Import/export functionality
- Output buffer fallback for comprehensive coverage
- Debug mode for troubleshooting
- GitHub Updater support for automatic updates
- Comprehensive test suite
  - PHPUnit tests (132 tests, 411 assertions)
  - Jest tests (40 tests)
  - PHPCS WordPress Coding Standards compliance

### Security

- Capability-based access control (manage_options)
- Nonce verification on all admin operations
- Input sanitization and output escaping
- REST API authentication requirements

[1.0.0]: https://github.com/code-atlantic/affiliate-link-injector/releases/tag/1.0.0
