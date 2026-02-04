=== Amazon Auto Poster Pro ===
Contributors: you
Tags: amazon, affiliate, auto post, importer
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Auto-import and auto-post Amazon affiliate products into WordPress.
Includes Best Rated shortcode, widget, and Gutenberg block.

== Installation ==
1. Upload the plugin folder to /wp-content/plugins/ OR upload the ZIP via Plugins → Add New.
2. Activate "Amazon Auto Poster Pro".
3. Go to Dashboard → Amazon Auto Poster Pro.
4. Add your Amazon Associate Tag and save.
5. Click "Run Import Now" to create demo products.

== Shortcodes ==
[amazon_products limit="10" category="electronics"]
[amazon_best_rated limit="10" category="kitchen"]
[amazon_latest limit="10"]
[amazon_product asin="B0XXXXXXX"]

== Notes ==
This plugin ships with a demo importer (placeholder products).
To fetch real Amazon items, integrate Amazon Product Advertising API in:
includes/class-aapp-importer.php
