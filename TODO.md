# Affiliate Link Injector - Future Enhancements

This document tracks future improvements and feature ideas identified during the expert specification panel review.

## Priority Legend
- **P1**: High priority - Next iteration
- **P2**: Medium priority - Future releases
- **P3**: Low priority - Nice to have

---

## Completed in v1.1.0

- [x] Exception handling in Processor (fail-safe)
- [x] Domain format validation (regex-based)
- [x] Filter hooks for extensibility
- [x] CSS class exclusion (`no-affiliate`)
- [x] PHPUnit test suite (unit + integration)

---

## P1 - High Priority (Next Release)

### Rule Priority Ordering
**Status**: Not started
**Description**: Add priority/order field to rules to handle overlapping domain matches.
**Use case**: User has rules for both `example.com` and `*.example.com` - need deterministic matching order.
**Implementation notes**:
- Add `priority` field to Rule class (integer, default 10)
- Sort rules by priority before matching
- Admin UI drag-and-drop reordering

### REST API Endpoints
**Status**: Not started
**Description**: Add WP REST API routes for rule management.
**Endpoints needed**:
- `GET /wp-json/affiliate-link-injector/v1/rules`
- `POST /wp-json/affiliate-link-injector/v1/rules`
- `GET /wp-json/affiliate-link-injector/v1/rules/{id}`
- `PUT /wp-json/affiliate-link-injector/v1/rules/{id}`
- `DELETE /wp-json/affiliate-link-injector/v1/rules/{id}`
- `GET /wp-json/affiliate-link-injector/v1/settings`
- `PUT /wp-json/affiliate-link-injector/v1/settings`

### Bulk Operations
**Status**: Not started
**Description**: Enable bulk actions on rules list.
**Features**:
- Select all / select none
- Bulk enable / disable
- Bulk delete with confirmation
- Duplicate rule

---

## P2 - Medium Priority (Future Releases)

### Analytics Dashboard
**Status**: Not started
**Description**: Track link modification statistics.
**Features**:
- Total links processed (per day/week/month)
- Links modified per rule
- Top domains by modification count
- Processing time metrics
**Implementation notes**:
- Use custom database table for performance
- Consider WP transients for caching
- Add "Stats" tab to admin page

### Audit Trail
**Status**: Not started
**Description**: Log rule changes for compliance and debugging.
**Features**:
- Track who changed what, when
- Store before/after state
- Retention policy (30/60/90 days configurable)
- Export audit log
**Implementation notes**:
- Custom post type or custom table
- User ID, timestamp, action, old/new values

### Link Type Filtering
**Status**: Not started
**Description**: More granular control over which links to process.
**Features**:
- Only external links
- Skip links in specific containers (nav, footer by CSS selector)
- Skip links with specific rel attributes
- Include/exclude by URL pattern (regex)

### Link Replacement Logging
**Status**: Not started
**Description**: Log every link replacement with full context for debugging and reporting.
**Features**:
- Log each replaced link with: original URL, modified URL, rule applied, page URL
- View log by rule, by page, or by domain
- Search and filter log entries
- Export log to CSV for analysis
- Optional: Real-time log view (AJAX polling)
- Retention settings (keep last N entries or N days)
**Implementation notes**:
- Custom database table for efficient querying
- Batch insert during output buffering to minimize performance impact
- Consider toggle to enable/disable logging (impacts performance)
- Log entry schema: `id, rule_id, page_url, original_url, modified_url, timestamp`

### Conditional Rules
**Status**: Not started
**Description**: Apply rules conditionally based on context.
**Conditions to support**:
- User logged in / logged out
- User role (e.g., skip for administrators)
- Post type
- Category/taxonomy
- Page template
- Geographic location (via IP)
- Time-based (start/end dates)

### Wildcard Domain Patterns
**Status**: Not started
**Description**: Support wildcard matching for domains.
**Examples**:
- `*.wpfusion.com` - Match all subdomains
- `wpfusion.*` - Match all TLDs
- `*.example.*` - Complex patterns
**Implementation notes**:
- Convert wildcards to regex
- Cache compiled patterns

---

## P3 - Low Priority (Nice to Have)

### Performance Monitoring
**Status**: Not started
**Description**: Track processing performance metrics.
**Features**:
- Average processing time per page
- Peak processing times
- Memory usage tracking
- Slow page warnings
- Performance degradation alerts

### Link Preview/Testing
**Status**: Not started
**Description**: Test rules without affecting live content.
**Features**:
- Preview mode for admins (show original + modified side by side)
- Test URL input with rule simulation
- Bulk test against sample content

### Shortcode Support
**Status**: Not started
**Description**: Add shortcodes for manual affiliate link control.
**Examples**:
```
[ali_link url="https://wpfusion.com" rule="wpfusion"]Get WP Fusion[/ali_link]
[ali_skip]<a href="...">Skip this link</a>[/ali_skip]
```

### Import from Other Plugins
**Status**: Not started
**Description**: Migration tools from competing plugins.
**Plugins to support**:
- ThirstyAffiliates
- Pretty Links
- Auto Affiliate Links

### Multisite Support
**Status**: Not started
**Description**: Network-level rule management.
**Features**:
- Network-wide rules
- Per-site rules
- Rule inheritance/override model
- Network admin settings page

### Click Tracking
**Status**: Not started
**Description**: Track when users click affiliate links.
**Implementation notes**:
- JavaScript-based click tracking
- Server-side redirect option
- Integration with analytics platforms (GA4, etc.)
**Privacy considerations**:
- Cookie consent integration
- GDPR compliance
- Data retention policies

---

## Technical Debt

### Interface Definitions
**Status**: Not started
**Description**: Add interfaces for main classes to improve testability and allow alternative implementations.
**Interfaces needed**:
- `Storage_Interface`
- `Processor_Interface`
- `Rule_Interface` (or keep as value object)

### Separate Admin Classes
**Status**: Not started
**Description**: Split Admin class into smaller focused classes.
**Proposed structure**:
```
Admin/
├── class-admin-page.php     (Menu registration, page rendering)
├── class-admin-ajax.php     (AJAX handlers)
├── class-admin-rest.php     (REST API endpoints)
└── class-admin-assets.php   (Script/style enqueueing)
```

### Database Migration System
**Status**: Not started
**Description**: Add version tracking and migration system for options.
**Why needed**: As plugin evolves, need to migrate stored data structures.
**Implementation**:
- Store version in option
- Run migrations on plugin update
- Rollback capability

---

## Ideas Parking Lot

Ideas that need more consideration before committing:

- **A/B Testing**: Test different affiliate tracking parameters
- **Affiliate Program API Integration**: Sync referral codes from affiliate platforms
- **Smart Link Replacement**: Replace product mentions with affiliate links (like Amazon Associates)
- **Broken Link Detection**: Alert when affiliate links return 404
- **Earnings Integration**: Pull in earnings data from affiliate platforms
- **Social Sharing**: Auto-add affiliate links to social sharing URLs
- **Email Integration**: Process affiliate links in email content (newsletter plugins)

---

## Contributing

To contribute ideas or implementations:
1. Check if the feature exists in this list
2. Open an issue on GitHub to discuss
3. Reference the TODO item in your PR

---

*Last updated: 2025-12-20*
*Generated from expert specification panel review*
