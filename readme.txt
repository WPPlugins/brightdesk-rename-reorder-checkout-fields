=== BrightDesk Rename & Reorder Checkout Fields ===
Contributors: sabhandari
Tags: woocommerce, checkout fields, checkout block
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Edit built-in checkout fields for WooCommerce in block and classic checkout. Export and import your field settings as JSON.

== Description ==

This free plugin adds controls under WooCommerce > Rename & Reorder Checkout Fields. Use them to rename built-in contact and address fields, choose which address fields appear, change their requirements, and set their positions. Address settings apply to billing and shipping and follow WooCommerce country rules.

Download your saved settings as a JSON file. To use them on another store, paste the file contents into Import and export.

== Installation ==

1. Install and activate WooCommerce 9.0 or later.
2. Install and activate BrightDesk Rename & Reorder Checkout Fields.
3. Open WooCommerce > Rename & Reorder Checkout Fields, edit your fields, and click Save checkout fields.

== Frequently Asked Questions ==

= Does it work with the Checkout block? =

Yes. Address settings apply to the Checkout block and classic shortcode checkout. The Checkout block keeps email in its own Contact information section. In classic checkout, you can also place the billing phone before the email field.

= Which fields stay required? =

WooCommerce requires a country to resolve address and shipping rules and a valid email address to process an order. Those fields stay visible and required. Test shipping, tax and payment rules in your store after changing address fields.

= How do I move settings to another store? =

Open Import and export and choose Download JSON. On the destination store, paste the file contents into the import box. Importing replaces the current field settings.

= What happens when I uninstall? =

Deleting the plugin removes its field settings. WooCommerce keeps its order and customer data.

== Screenshots ==

1. Rename the Company field, hide Address line 2, and set field positions in the WordPress admin.
2. The live Checkout block shows the Business name field.
3. Download a JSON copy of your settings or paste JSON to import settings from another store.

== Changelog ==

= 1.0.0 =
* Initial release.
