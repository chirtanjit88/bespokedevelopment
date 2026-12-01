=== WooCommerce Product ACF Export & Import ===
Contributors: chiranjitdas
Tags: woocommerce, acf, export, import, advanced custom fields, csv, product import, product export
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bulk export and import WooCommerce products with full fidelity support for Advanced Custom Fields (ACF / SCF), repeaters, image sideloading, specifications, and native WooCommerce CSV integration.

== Description ==

WooCommerce Product ACF Export & Import is a robust, high-performance plugin designed to solve the common challenge of exporting and importing WooCommerce products with associated Advanced Custom Fields (ACF / Secure Custom Fields).

Standard WooCommerce CSV tools often struggle or ignore complex custom fields like repeaters, hamper item breakdowns, specifications, and external images. This plugin seamlessly bridges that gap.

### Key Features

* **Complete ACF Support**: Automatically detects all ACF / SCF field groups attached to the `product` post type.
* **Complex ACF Field Handling**:
  * **Repeaters**: Supports both JSON format (for multi-subfield repeaters like Hamper Contents or FAQs) and pipe-delimited format (for single-column checklists).
  * **Images & Files**: Converts IDs to portable URLs on export, and automatically sideloads/downloads external image URLs into the WordPress Media Library on import.
  * **WYSIWYG, Text, Textarea, Numbers, Dates**: Full fidelity preserved with RFC 4180 standard escaping.
  * **Select, Radio, Checkboxes**: Properly parsed and mapped.
* **Filtering & Column Selection**:
  * Filter exports by Product Category, Product Status, Product Type, and Stock Status.
  * Granular checkboxes to include or exclude any core WooCommerce column or specific ACF field group.
* **Intelligent Importer**:
  * Drag-and-drop CSV upload with automatic delimiter detection (comma, semicolon, tab).
  * Auto-mapping engine matches CSV headers to WooCommerce core fields and ACF fields.
  * Product matching by SKU, ID, or Title.
  * Choice of action: Update & Create, Update only, or Create only.
* **Chunked Batch Processing via AJAX**:
  * Processes large product catalogs in chunks (e.g., 10 or 25 rows per batch) preventing PHP memory or execution timeouts.
  * Real-time progress bar, statistical counter cards (Created, Updated, Skipped, Errors), and live activity console.
* **Sample Template Generator**:
  * One-click download of a pre-populated sample CSV template containing all registered ACF product fields and core attributes with realistic mock values.
* **Native WooCommerce Integration**:
  * Automatically registers ACF fields into WooCommerce's built-in CSV tools under Products → Export and Products → Import.

== Installation ==

1. Upload the `wc-product-acf-export-import` directory to your `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Access the plugin via **Products → ACF Export / Import** in your WordPress dashboard.

== Changelog ==

= 1.0.0 =
* Initial release with full ACF repeater, image sideloading, AJAX batch importer, and WooCommerce native export/import hooks.

