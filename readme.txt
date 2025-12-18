=== Affiliate Link Injector ===
Contributors: danieliser
Tags: affiliate, links, tracking, marketing, automation
Requires at least: 6.2
Tested up to: 6.9
Stable tag: 1.0.0
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically appends affiliate tracking parameters to links targeting specific domains across all content contexts.

== Description ==

Affiliate Link Injector automatically adds affiliate tracking data to any links pointing to configured domains. Set it once, and every link to that domain—whether in posts, pages, widgets, comments, or any page builder—will have your affiliate tracking appended.

= Features =

* **Multiple Format Support**: Path-based (`/ref/123/`) or query-string (`?ref=123`) tracking
* **Universal Coverage**: Works with Gutenberg, Bricks Builder, Classic Editor, widgets, and more
* **Multi-Domain Rules**: Configure different tracking for different affiliate programs
* **Subdomain Matching**: Optionally include subdomains (e.g., docs.example.com)
* **Path Exclusions**: Exclude specific paths (cart, checkout) from tracking
* **Import/Export**: Backup and transfer rules between sites
* **Output Buffer Fallback**: Optional comprehensive coverage for other page builders

= Supported Rendering Contexts =

* Gutenberg Block Editor (via `render_block` filter)
* Bricks Builder (via `bricks/frontend/render_data` filter)
* Classic Editor content
* Text and Block widgets
* Post excerpts
* Comment content
* REST API responses
* Any content passing through `the_content` filter

= Example Use Cases =

**WP Fusion Affiliate** (path-based):
- Domain: `wpfusion.com`
- Format: Path
- Affiliate Path: `ref/95`
- Result: `wpfusion.com/docs/` → `wpfusion.com/docs/ref/95/`

**ConvertKit Affiliate** (query-based):
- Domain: `convertkit.com`
- Format: Query
- Query Params: `lmref=abc123`
- Result: `convertkit.com/pricing` → `convertkit.com/pricing?lmref=abc123`

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/affiliate-link-injector/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to Settings → Affiliate Links to configure your rules

== Configuration ==

1. Navigate to **Settings → Affiliate Links**
2. Click **Add New Rule**
3. Enter the target domain (e.g., `wpfusion.com`)
4. Choose tracking format (Path or Query)
5. Enter your affiliate tracking data
6. Optionally configure subdomain matching and path exclusions
7. Save the rule

= Global Settings =

* **Output Buffer Fallback**: Enable for page builders like Elementor or Divi that may not use standard WordPress filters. Slightly impacts performance.
* **Debug Mode**: Logs processing information to the browser console.

== Frequently Asked Questions ==

= Will this modify my database content? =

No. The plugin modifies links at render time only. Your original content remains unchanged.

= Does it work with Elementor/Divi? =

Enable the "Output Buffer Fallback" option in settings for best compatibility with page builders that don't use standard WordPress filters.

= Can I use different tracking for different domains? =

Yes! You can create multiple rules, each with different domains and tracking configurations.

= Will it affect my site's performance? =

The plugin is optimized for performance:
- Early bail if no links in content
- Domain pre-check before parsing
- Uses WordPress HTML API (10-100x faster than regex)
- Caches rules per request

On typical pages with 10-50 links, processing takes less than 5ms.

= Can I exclude certain pages or paths? =

Yes. Each rule has an "Exclude Paths" option where you can specify paths that should not have tracking added (e.g., `/cart`, `/checkout`).

== Changelog ==

= 1.0.0 =
* Initial release
* Multi-domain rule support
* Path and query format tracking
* Gutenberg, Bricks, and Classic Editor support
* Admin interface with AJAX operations
* Import/Export functionality
* Output buffer fallback option

== Upgrade Notice ==

= 1.0.0 =
Initial release of Affiliate Link Injector.
