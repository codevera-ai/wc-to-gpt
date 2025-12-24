=== WC to GPT ===
Contributors: codeveraai
Tags: woocommerce, chatgpt, openai, product feed, jsonl
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Generates ChatGPT-compatible product feeds following OpenAI's product feed specification.

== Description ==

WC to GPT generates ChatGPT-compatible product feeds for your WooCommerce store. The plugin creates JSONL files following OpenAI's product feed specification, allowing ChatGPT to provide accurate product recommendations to your customers.

= Features =

* Generates JSONL product feeds compatible with OpenAI's specification
* Automated feed generation via WP-Cron
* Customisable product categories
* Secure feed access with authentication
* Automatic feed regeneration when products change
* Clean, efficient code following WordPress standards

= Requirements =

* WordPress 6.0 or higher
* WooCommerce 7.0 or higher
* PHP 7.4 or higher

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/wc-to-gpt` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Navigate to WooCommerce > GPT Feed to configure the plugin.
4. Select which product categories to include in the feed.
5. Enable automatic feed generation and configure the schedule.
6. Copy the feed URL to use with ChatGPT.

== Frequently Asked Questions ==

= What is a ChatGPT product feed? =

A ChatGPT product feed is a structured data file that allows ChatGPT to access your product catalogue. This enables ChatGPT to provide accurate product recommendations based on customer queries.

= How often is the feed updated? =

The feed is regenerated automatically based on your configured schedule (hourly, twice daily, daily, or weekly). You can also manually regenerate the feed at any time.

= Is the feed secure? =

Yes, the feed requires authentication to access. Each feed URL includes a unique security key that is required to download the feed.

= What format is the feed in? =

The feed is in JSONL (JSON Lines) format, compressed with gzip. This is the format specified by OpenAI for product feeds.

== Screenshots ==

1. Feed status dashboard
2. Scheduler settings
3. Category selection

== Changelog ==

= 1.0.0 =
* Initial release
* JSONL feed generation
* Automated scheduling
* Category filtering
* Secure feed access

== Upgrade Notice ==

= 1.0.0 =
Initial release.
