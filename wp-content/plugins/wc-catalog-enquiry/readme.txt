=== WooCommerce Catalog Mode & Product Enquiry ===
Contributors: antigravity
Tags: woocommerce, catalog mode, enquiry, product enquiry, quote
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
WC requires at least: 5.0
WC tested up to: 9.5
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Converts your WooCommerce store into an elegant catalog mode with customizable Enquire Now buttons, interactive popup modals, email alerts, and administrative enquiry management.

== Description ==

**WooCommerce Catalog Mode & Product Enquiry** provides store owners with a lightweight, secure, and modern way to transform WooCommerce into an inquiry-based catalog. Replace purchasing mechanisms with a sleek "Enquire Now" button that triggers an accessible popup modal pre-populated with authoritative product information.

### Key Features

* **Complete Catalog Mode Control**: Seamlessly disable "Add to Cart" across shop loops, category archives, and single product pages.
* **Hide Product Prices**: Optionally conceal product pricing globally or maintain prices while disabling checkout.
* **Cart & Checkout Redirection**: Optionally hide cart and checkout pages, redirecting visitors back to the product catalog.
* **Selective Catalog Rules**: Apply catalog mode only to selected product categories or exclude specific products by ID.
* **Smart "Enquire Now" Button**: Fully customizable button colors, hover states, border radius, and custom CSS classes.
* **Interactive Popup Modal**: Beautiful glassmorphic popup modal that opens instantly without page reloads, pre-populating product title, SKU, and thumbnail.
* **Variable Product Intelligence**: Intelligently captures selected variation attributes (color, size, material) and validates variation relationships on the server.
* **Email Notifications & Confirmations**: Sends HTML notifications to store administrators and optional acknowledgement emails to customers with dynamic placeholder support.
* **Admin Enquiry Management**: Dedicated admin dashboard under **WooCommerce &rarr; Product Enquiries** featuring search, date filters, status tracking (New, In Progress, Responded, Closed), quick view modal, and CSV export.
* **Robust Security**: Built with nonces, input sanitization, authoritative WooCommerce product lookups, honeypot spam protection, and IP rate limiting.
* **HPOS Compatible**: Fully compatible with WooCommerce High-Performance Order Storage (HPOS).

== Installation ==

1. Upload the `wc-catalog-enquiry` folder to the `/wp-content/plugins/` directory, or upload `wc-catalog-enquiry.zip` via **Plugins &rarr; Add Plugin &rarr; Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **WooCommerce &rarr; Catalog Enquiry** to configure your catalog settings and button styles.
4. View incoming inquiries under **WooCommerce &rarr; Product Enquiries**.

== Frequently Asked Questions ==

= Does this plugin work with variable products? =
Yes! When browsing a variable product, customers can select variations (e.g. Size, Color) and the Enquire Now button will capture the selected variation and its exact attributes.

= Can I exclude certain products from Catalog Mode? =
Yes. In **WooCommerce &rarr; Catalog Enquiry &rarr; Catalog Mode**, you can specify a comma-separated list of product IDs to exclude, or limit catalog mode to specific product categories.

= Can I export enquiries to CSV? =
Yes. In **WooCommerce &rarr; Product Enquiries**, click the "Export to CSV" button to download customer enquiries with all product context and messages.

= Does disabling the plugin restore normal shopping? =
Yes. All WooCommerce purchasing functionality, templates, and buttons are restored immediately when the plugin or catalog mode is disabled.

== Changelog ==

= 1.0.0 =
* Initial release with full Catalog Mode, Enquire Now modal, email notifications, enquiry management, and CSV export.
