=== Ultra Simple PayPal Shopping Cart ===
Contributors: mikecastrodemaria
Donate link: https://www.ultra-prod.com
Tags: shopping cart, ecommerce, checkout, payments, block
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.2
Stable tag: 6.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a shopping cart and "Add to cart" buttons anywhere with a shortcode, a block or an Elementor widget. Customers pay with PayPal.

== Description ==
= Introduction =

Ultra Simple PayPal Shopping Cart allows you to add an 'Add to Cart' button on any posts or pages. It also allows you to add/display the shopping cart on any post or page or sidebar easily.
The shopping cart shows the user what they currently have in the cart and allows them to remove the items. You can also add a form between the cart validation and the paypal submit if you choose a 3 step process.

Ultra Simple PayPal Shopping Cart plugin, interfaces with the Paypal sandbox to allow for testing. You need to set up a developer test account for the sandbox at Paypal. Simply put you paypal sandbox merchant
email address in the admin panel, and click the 'test' radio button.
Other new features include, Price Variations, interface text's personalization, CSS call for the 'Add to cart button' and many other improvements, including bug correction too.

This plugin customisable in the plugin admin and 100% customisable by CSS.
To style the 'add to cart' button use cart button class style in the admin. Eg.

For support and updates, please visit [Ultra Simple PayPal Shopping Cart Support Forum](https://wordpress.org/support/plugin/wp-ultra-simple-paypal-shopping-cart/ "go to Ultra Simple PayPal Shopping Cart forum")

= Shopping Cart Setup Video Tutorials =

There is 2 video tutorials to show you how to setup the shopping cart on your site.

[youtube https://www.youtube.com/watch?v=Td_maZktJ1c]

[youtube https://www.youtube.com/watch?v=SKkWHm3wo3E]


= Extensive payment options =
*   PayPal Shopping Cart Accept PayPal Express Checkout.


= Features =

* shortcode : Create "add to cart" button with options if needed (price, shipping, options variations). The cart's shortcode can be displayed on posts or pages.
* Theme’s function : Use function to add dynamic "add to cart" button directly in your theme with dynamic data.
* Configurations : Usefull strings can be customised to give a specific word for your business.
* Sandbox : You can use Paypal sandbox to test your integration before go live.
* Minimal number of configuration items to keep the plugin lightweight.
* Sell any kind of tangible products from your site.
* Ability to sell services from your site.
* Sell any type of media file that you upload to your WordPress site. For example: you can sell ebooks (PDF), music files (MP3), audio files, videos, photos, images, etc.
* Show a nicely formatted product display box on the fly using a simple shortcode.
* Collect special instructions from your customers on the PayPal checkout page.
* Compatible with WordPress Multi-site Installation.
* Ability to specify SKU (item number) for each of your products in the shortcode.
* Ability to customise the add to cart button image and use a custom image for your purchase buttons.
* Ability to add a compact shopping cart to your site using a shortcode.
* Ability to show shopping cart with product image thumbnails.
* Works nicely with responsive WordPress themes.
* Can be translated into any language.
* and more...

And if something designs, don't hesitate to ask, we love new challenges who make us better.

== Usage ==

* To add the ‘Add to Cart’ button on you theme’s template files, use <?php echo wpussc_print_cart_button_for_product(‘PRODUCT-NAME’, PRODUCT-PRICE); ?> . Replace PRODUCT-NAME and PRODUCT-PRICE with the actual name and price.
* To display the numbers of items in cart use <?php echo wpusc_cart_item_qty(); ?> . The string display are set in the plugin's settings.
* To add the 'Add to Cart' button simply add the trigger text [wp_cart:PRODUCT-NAME:price:PRODUCT-PRICE:end] to a post or page next to the product. Replace PRODUCT-NAME and PRODUCT-PRICE with the actual name and price.
* To add the 'Add to Cart' button on the sidebar use the widget.
* To add the 'Add to Cart' button on you theme's template files, use the following function:  . Replace PRODUCT-NAME and PRODUCT-PRICE with the actual name and price. You can use price and shipping variation too.
* To add the shopping cart to a post or page (eg. checkout page) simply add the shortcode [show_wp_shopping_cart] to a post or page or use the sidebar widget to add the shopping cart to the sidebar. The shopping cart will only be visible in a post or page when a customer adds a product.

* You must use [validate_wp_shopping_cart] shortcode on another page if you want to use the 3 steps process.
1. Create a page with the shortcode [validate_wp_shopping_cart]
2. Create a page with your form (Cform2 is the better choice) and do the following configuration to your form:
3. Uncheck "Ajax enabled",
4. Go to Form Settings, Core Form Admin / Email Options section, Redirect option, and check enable alternative success page (redirect), plus past your final page's URL (the page who contain [show_wp_shopping_cart] tag)
5. Create a page with the shortcode [show_wp_shopping_cart]

**Using Shipping**

1. To use per product shipping cost use the following shortcode text in you post/page.
[wp_cart:PRODUCT-NAME:price:PRODUCT-PRICE:shipping:SHIPPING-COST:end]

Using Variation Control
1. To use variation control use the following trigger text
[wp_cart:PRODUCT-NAME:price:PRODUCT-PRICE:var1[VARIATION-NAME|VARIATION1|VARIATION2|VARIATION3]:end]
eg. [wp_cart:Demo Product 1:price:15:var1[Size|Small|Medium|Large]:end]

2. To use price variation use the following trigger text (use dot for price cents separator please)
[wp_cart:PRODUCT-NAME:price:[VARIATION-NAME|VARIATION-LABEL1,VARIATION-PRICE1|VARIATION-LABEL2,VARIATION-PRICE2|VARIATION-LABEL3,VARIATION-PRICE3]:end]
eg. [wp_cart:Demo Product 1:price:[Size|Small,1.10|Medium,2.10|Large,3.10]:shipping:SHIPPING-COST:end]

3. To use price variation and shipping variation use the following trigger text (use dot for price cents separator please)
[wp_cart:PRODUCT-NAME:price:[VARIATION-NAME|VARIATION-LABEL1,VARIATION-PRICE1|VARIATION-LABEL2,VARIATION-PRICE2|VARIATION-LABEL3,VARIATION-PRICE3]:shipping:[SHIPPING-NAME|VARIATION-LABEL1,VARIATION-PRICE1|VARIATION-LABEL2,VARIATION-PRICE2|VARIATION-LABEL3,VARIATION-PRICE3]:end]
eg. [wp_cart:Demo Product 1:price:[Size|Small,1.10|Medium,2.10|Large,3.10]:shipping:[Shipping|normal,1.5|fast,10.5]:end]

4. To use multiple variation option use the following trigger text:
[wp_cart:PRODUCT-NAME:price:PRODUCT-PRICE:var1[VARIATION-NAME|VARIATION1|VARIATION2|VARIATION3]:var2[VARIATION-NAME|VARIATION1|VARIATION2]:end]
eg. [wp_cart:Demo Product 1:price:15:shipping:2:var1[Size|Small|Medium|Large]:var2[Color|Red|Green]:end]

Keyword list :
* price eg. 45.50 or a list like price:[Size|Small,1.10|Medium,2.10|Large,3.10],
* shipping : eg. 3.50 or a list like price:[Shipping type|regular mail,1.10|express mail,2.10|priority mail,3.10],
* var1 : eg. var1[Size|Small|Medium|Large] ,
* var2 : eg. var2[Color|Red|Green]
* var3, etc.

== Installation ==

= Automatic installation =

To do an automatic install, log in to your WordPress dashboard, navigate to the Plugins menu and click Add New.

In the search field type "Ultra simple PayPal Shopping Cart" and click Search Plugins. Once you've found it you can view details, the rating and the description. You can install it by simply clicking Install Now.
You're ready to sell!

= Manual Installation =

Upload the Ultra Simple PayPal Shopping Cart plugin to your WordPress plugin directory, activate it, put payment's shortcode to your posts or pages, and add cart's shortcode or widget.
You're ready to sell!

1. Unzip and Upload the folder 'wordpress-paypal-shopping-cart' to the '/wp-content/plugins/' directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Settings and configure the options eg. your email, Shopping Cart name, Return URL etc.
4. Use the trigger text to add a product to a post or page where u want it to appear.

== Frequently Asked Questions ==
= Can this plugin be used to accept paypal payment for a service or a product? =
Yes
= Does this plugin have shopping cart =
Yes
= Can the shopping cart be added to a checkout page? =
Yes
= Does this plugin has multiple currency support? =
Yes
= Is the 'Add to Cart' button customizable? =
Yes
= Does this plugin use a return URL to redirect customers to a specified page after Paypal has processed the payment? =
Yes
= How can I add a buy button on the sidebar widget of my site? =
Check the documentation on [how to add buy buttons to the sidebar](https://www.tipsandtricks-hq.com/ecommerce/wordpress-shopping-cart-additional-resources-322#add_button_in_sidebar)
= Can I use this plugin to sell digital downloads? =
Yes. See the [digital download usage documentation](https://www.tipsandtricks-hq.com/ecommerce/wp-simple-cart-sell-digital-downloads-2468)
= Can I configure discount coupon with this shopping cart plugin? =
Yes. you can setup discount coupons from the "Coupon/Discount" interface of the plugin.
= Can I configure product sale notification so I get notified when a sale is made? =
Yes. You can configure sale notification from the "Email Settings" interface of the plugin.
= Can I modify the product box thumbnail image? =
Yes.
= Can I customize the format of the price display? =
Yes.
= Can the customers be sent to a cancel URL when they click "cancel" from the PayPal checkout page? =
Yes.
= What is the 3 step process? =
1. add items to cart
2. collect buyer information on a form
3. process transaction via paypal
(2 step process is steps 1 and 3 above)

== Screenshots ==

* screenshot-1.png screenshot-2.png screenshot-3.png screenshot-4.png screenshot-5.png
* Visit [the plugin site](https://www.ultra-prod.com) for more screenshots.
* Support [WUSPSC forum](https://wordpress.org/support/plugin/wp-ultra-simple-paypal-shopping-cart).

== Credits ==

Copyright 2011-2026 by Mike Castro Demaria & Ultra Prod Team

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software Foundation,
Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA

== Changelog ==

* More Changelog can be found at [Ultra Prod forum](https://www.ultra-prod.com/developpement-support/ "Ulra Prod forum").
= 4.0.0 =
* base improvement
= 4.0.2 =
* bugs correction : Items with single price display in cart with zero value (thanks Lance) and button code display
= 4.1.0 =
* Add feature : Unlimited variations, shipping variation
* Add translation : Spanish translated (automatic, please correcte it if you can).
= 4.1.1 =
* Bug correction : submit new Quantity dont work correctly when you use variation of the price (thanks polkan)
* Bug correction : text "Your Cart is Empty" will display on the Checkout Page (thanks dannidar)
= 4.1.2 =
* Compatibility: rename differents functions to avoid duplicate function name in theme or other plugin.
* Update : label and named class for input in cart form.
* Add : About tab, if you like my work ;-) .
= 4.1.2.1 =
* Bug correction : Embed code for template bug, price is not accepted (thanks iamfabian)
= 4.1.3 =
* Add feature : Checkbox to enable or disable empty cart message on page/post and widget
* Add feature : Checkbox to enable or disable items in cart count cart message on page/post and widget
* Bug correction : Settings link on plugin list was wrong
* Bug correction : Images on about was not in the package
= 4.2.0 =
* Add feature : Add the posibility to propose a 3 steps Paypal redirect (Step-1 cart s validation, Step-2 use and form page who redirect to page 3,Step-3 cart paypal validation and redirect.)
* Add feature : Add [validate_wp_shopping_cart] shortcode for step1 cart,  [show_wp_shopping_cart] is always available for 1 step cart or final step cart.
* Enhancement : rename functions
* Enhancement : Add class to variation select menu
* Enhancement : Add locate paypal button in EN, FR, DE, IT, ES
* Cleaning : Clean and add class / id. Removing style tag in the html code
= 4.2.1 =
* Add feature : Add a new option switch, display products URL in cart.
* Bug correction : Usage and redme doc error, show_wp_shopping_cart instead show_wpus_shopping_cart (thanks simstace)
= 4.2.2 =
* Add feature : Add a new function to display items count in template wpusc_cart_item_qty() .
* Add feature : Paypal button use default language or can be customized usin wp_cart_xpcheckout_button class.
* Enhancement : readme is  rewrited to add clarity (thanks jr-whs)
= 4.3.0 =
* Add feature : Add quantity box who can be enables / disabled .
* Enhancement : cleaning code and restructuration ton prepare upcoming V5
= V4.3.2 =
* Bugfix : shortcode in the same post/page was recursiv, sorry (Thanks TC)
= V4.3.3 =
* Bugfix : quantity error on template call code, corrected now (Thanks Raylance)
= V4.3.4 =
* Enhancement : reload button for qty and message display using jQuery
= V4.3.5 =
* Enhancement : "checkout" and "add to cart" buttons can be clearly customized a bunch of html correction.
* Add feature : Add VAT to items
* Add feature : shipping can be display as "Free"
* Bugfix : th missing on cart
= V4.3.6 =
* Enhancement : add more class and id to the cart html table
= V4.3.7 =
* Add feature : Add thumbnail option is the post has thumbnail (1 shortcode per post only)
= V4.3.7.2 =
* Bugfix : widget colspan 4 and jQuery no conflict added
* Enhancement : add more class in the CSS
= V4.3.8.1 =
* Enhancement : WP 3.8.1 validation
= V4.3.8.2 =
* Bugfix : affiliate platform - errors on return from PayPal when using the IPN (Thanks Mark Phillips)
= V4.3.8.3 =
* Enhancement : WP 4.0 validation
= V4.3.8.4 =
* Bugfix : checkoutButtonName correction if using custom button (thanks Lucy)
* Enhancement : Update 3 step process help using Contact form 7 ( https://wordpress.org/plugins/contact-form-7/ ) instead Cform2 who is discontiued ( http://www.deliciousdays.com/cforms-plugin/ ).
= V4.3.8.5 =
* Bugfix : remove "Warning Invalid argument supplied for foreach() 141" message.
= V4.3.8.6 =
* Enhancement : WP 4.2.2 validation
= V4.3.8.7 =
* Bug correction : Tax correctly transmited to paypal
* Add feature : Shipping fee is added only once, or per quantities.
= V4.3.8.8 =
* I18n correction and links update
= V4.3.8.9 =
* add VAT/tax display custom string
= V4.3.9.0 =
* notice remove on addToCartButton (Wordfence report)
= V4.3.9.2 =
* Enhancement : add jasonwoof patch to sanitized and encoded post data appears in html output (thanks jasonwoof)
= V4.3.9.3 =
* Bugfix : WP V4.6 testing and PayPal ipn file was missing sorry
= V4.3.9.4 =
* Enhancement : WP 4.7 validation
= V4.3.9.5 =
* Bugfix : duplicate amount_x field from the form
= V4.3.9.6 =
* Bugfix : remove PHP notice, clean more CSS, change translation way to make it more compatible, and add features, now if you add 0 as qty of an item, it removes the item and update cart
= V4.3.9.7 =
* Bugfix : php 5.5 compatibility
= V4.4 =
* Enhancement : add debug on/off and dynamic log file creation for better security (Thanks Paul King)
= V4.5 =
* security : add nonce WP system for better security against XSS (https://codex.wordpress.org/Function_Reference/wp_verify_nonce) ( thanks Yuta Kikuchi / Sukhdevi K )
= V4.5.1 =
* Enhancement : code cleaning, 5.5.3 tests, and update to follow recent WP.org requirement security and guideline check (Thanks Dang Dung Ha N.)
= V4.5.2 =
* Enhancement : new code cleaning
= V4.5.3 =
* Enhancement : compatibility with php 8 and code cleaning
(thanks MaitreyaLeLion)
= V4.6.0 =
* New version with block of gutenberg editor
= V5.0.0 =
* Big update on backend appearance  
* Major update to shopping cart appearance  
* Discount codes added  
* French, Spanish and German translations updated
* Minor updates and fixes (thanks Jules B.)  

= V5.0.2 =
* Responsive CSS

= V5.1.0 =
* Security: PayPal IPN validation over HTTPS with certificate verification, SQL injection and PHP 8 fixes, logs moved to a private directory
* Security: CSRF protection (nonce) and capability checks on all discount code admin actions
* Security: hardened session cookies (HttpOnly, Secure, SameSite=Lax), XSS escaping in cart output, ABSPATH guards on all files
* Bugfix: discount codes table no longer dropped (data loss) on plugin reactivation
* Cleanup: repository hygiene (.svn metadata, debug.log, backups removed)

= V6.0.0 =
* New : 8 Gutenberg blocks (cart, add to cart, simple / double / price / shipping variations, validation step, customer form)
* New : 8 Elementor widgets matching the blocks, loaded only when Elementor is active
* New : built-in customer details form for the 3 steps checkout (block, Elementor widget and [wpussc_checkout_form] shortcode), with optional e-mail notification
* New : plugin renamed "Ultra Simple PayPal Shopping Cart" (the plugin folder, the text domain and your settings do not change)
* Security : prices and shipping costs of "Add to cart" forms are signed by the site, an edited price is refused
* Security : every cart action (add, update, remove, discount code) is protected by a nonce
* Security : the PayPal IPN listener now runs inside WordPress (no more direct file access), checks the receiver and the paid amount against the cart, and e-mails the administrator when they do not match
* Security : discount amounts are recomputed from the cart on every display, and discount usage is counted once the payment is verified
* Security : escaping of the settings page and of the cart output, settings values are unslashed and sanitized
* Security : icons are bundled with the plugin, nothing is loaded from a third party CDN any more
* Bugfix : settings checkboxes were all saved with the value of the "collect address" checkbox
* Bugfix : shipping costs with decimals were truncated, shipping variations were ignored in the cart total
* Bugfix : two "Add to cart" tags on the same line were merged, PHP 8 warnings on price variations
* Bugfix : translations are loaded on "init" (WordPress 6.7+ notice), cart session is opened with hardened cookies only
* Enhancement : uninstall routine, removal of the scaffold folders and duplicate images, tested with WordPress 7.1

= V6.0.1 =
* Enhancement : the plugin is now published by Ultra Prod SAS (author, support and website links)

= V6.0.2 =
* Enhancement : the plugin functions are now prefixed with wpussc_ (for example wpussc_print_cart_button_for_product), the previous names keep working as deprecated aliases
* Enhancement : the settings page scripts (tabs, discount code form) are loaded from an enqueued file instead of inline script tags
* Enhancement : the PayPal IPN debug log is written through the WordPress filesystem API and capped at 256 KB

= V6.1.1 =
* Enhancement : the PHP session that stores the cart is no longer started in the admin, AJAX, cron, REST API, XML-RPC and WP-CLI requests. It is only started on the front end when the visitor already has a cart session or sends a form, and it is released at the end of each request. This removes the Site Health warnings ("active PHP session", loopback request) and keeps plain pages cacheable
* Enhancement : no cart session is started when PayPal sends its payment notification (IPN)
* New : "wpussc_needs_session" filter to decide whether the cart session is started for a request
* Enhancement : the settings screens no longer load the Poppins font from Google Fonts, they use the WordPress admin system fonts (no request to a third party)

= V6.1.2 =
* Enhancement : the PayPal partner codes of the plugin author ("mrb" and "bn") are no longer sent with the orders by default. A new "Support the author" setting, off by default, lets you add them
* Enhancement : the "Create a PayPal account" link of the settings page is now clearly labelled as a referral link
* Enhancement : the links to Amazon and the album covers are removed from the settings page
* Enhancement : the "Readme" tab uses a small built-in converter, the bundled Parsedown library is removed
* Enhancement : the bundled translations are only loaded by the plugin where WordPress does not load them itself (WordPress older than 6.8 without a WordPress.org language pack). load_plugin_textdomain() is no longer called

= V6.1.3 =
* Enhancement : the PayPal partner codes of the plugin author ("mrb" and "bn") are sent with every order again, as in the versions before 6.1.2. The "Support the author" checkbox is replaced by a notice on the settings page, and the codes are documented in the "External services" section of the readme

= V6.1.0 =
* Bugfix : the "Readme" tab of the settings page was empty in released versions, it now shows the content of readme.txt
* New : product wizard (Settings > Ultra simple Cart: add a product): four steps to enter your PayPal account, describe a product, add optional drop-down lists (with or without a price per choice) and create the product page and the cart page
* New : "Activity" tab on the settings page, with a getting started checklist and a one click test of the connection to PayPal
* New : payment journal (date, amount, PayPal status, transaction ID and a link to the payment in PayPal). No customer name, address or card detail is stored
* New : contacts sent with the customer form can be listed, exported (CSV) and deleted from the "Activity" tab
* New : customer form consent box, "e-mail only" mode that stores nothing on the site, and automatic deletion of contacts after a number of days
* New : the customer form contacts are available to the WordPress personal data export and erase tools, and a paragraph is suggested for your privacy policy page
* New : optional reassurance notice under the PayPal button
* New : the PayPal diagnostic log can be read from the "Activity" tab
* Enhancement : on new installs the customer form only asks for a name and an e-mail address, the other fields can be turned on in the settings
* Enhancement : French, German and Spanish translations of the customer form and of the new screens

== External services ==

This plugin sends your customers to PayPal to pay, and talks to PayPal to confirm payments.

* When a customer clicks the checkout button, the browser submits the cart content (item names, quantities, prices, shipping, currency, your PayPal e-mail and an order reference) to PayPal (https://www.paypal.com, or https://www.sandbox.paypal.com in test mode).
* After a payment, PayPal notifies your site. The plugin sends this notification back to PayPal (https://ipnpb.paypal.com, or https://ipnpb.sandbox.paypal.com in test mode) to confirm it is genuine. The "Test the connection to PayPal" button of the settings page calls the same address, with an empty message.

The "Create a PayPal account" link of the settings page is a referral link: the author of the plugin may receive a commission from PayPal when a site owner opens an account through it. It is labelled as such on the settings page.

Each order sent to PayPal carries two fields that identify this plugin and its author to PayPal: "bn" (the PayPal identifier of the integration) and "mrb" (the author's PayPal partner identifier). PayPal may pay the author a commission, which funds the free support. These fields contain no data about you or your customers and change nothing to prices or fees. This is also stated on the settings page.

PayPal is provided by PayPal Holdings, Inc.: [terms of use](https://www.paypal.com/legalhub/useragreement-full), [privacy policy](https://www.paypal.com/legalhub/privacy-full).

== Upgrade Notice ==

= 6.1.3 =
The plugin author's PayPal partner codes are sent with the orders again, and this is now documented in the settings and the readme. No change to payments.

= 6.1.2 =
Clean-up release: the author's PayPal partner codes are only sent with the orders if you turn on "Support the author", and a third-party library is removed. No change to payments.

= 6.1.1 =
The cart session is now only started on the front end, which removes the Site Health warnings about PHP sessions. No change to payments.

= 6.1.0 =
New "Activity" tab (checklist, payment journal, contacts) and privacy options. The customer form now shows a consent box: you can turn it off in the settings.

= 6.0.2 =
Maintenance release: the PayPal IPN debug log now uses the WordPress filesystem API. No change to payments.

= 6.0.1 =
Publisher details updated (Ultra Prod SAS). No functional change since 6.0.0.

= 6.0.0 =
Security and feature release: signed prices, protected cart actions, safer PayPal notifications, Gutenberg blocks and Elementor widgets. Requires WordPress 6.2. Backup your site first.

= 5.1.0 =
Security release: safer PayPal notifications, protected discount code administration, hardened sessions.
