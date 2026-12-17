=== Fijnhorst DTF Gang Sheet Builder ===
Contributors: fijnhorst
Tags: dtf, gang sheet, print on demand, product designer, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let customers build DTF gang sheets on your product pages and pay through your normal WooCommerce checkout. Get 300 DPI print files.

== Description ==

Fijnhorst DTF Gang Sheet Builder adds an "Open GangSheet Builder" button to the WooCommerce simple products you choose. Your customers upload their artwork, lay it out on the sheet size they want, and add the finished gang sheet to your normal WooCommerce cart.

Checkout, payment, tax and shipping stay in WooCommerce. When the order is paid, the hosted service builds the 300 DPI print file, you get a free email with a preview, and the order screen lets you download the file.

**This plugin connects to a hosted service.** The builder itself runs on the Fijnhorst hosted builder service at https://builder.fijnhorst.co.za, which builds the gang sheet and renders the print files on its own servers. See the External services section below for exactly what is sent and when.

= Features =

* Works with your existing WooCommerce checkout, payment gateways and shipping.
* You set the sheet sizes and prices, in metric (mm and meter) or imperial (inches).
* The price is signed by the builder, so it cannot be changed in the browser.
* Roll width, spacing, sheet margin and bleed guide settings.
* Auto-mirror for DTF transfers.
* Your shop logo, accent colour and a light or dark builder theme.
* 300 DPI transparent PNG and print-ready PDF print files.
* Download print files straight from the WooCommerce order screen once an order is paid.
* Free email to the shop admin for every paid gang sheet order, with a low-resolution preview.
* No key, account or setup on the service: the shop registers itself.
* Compatible with WooCommerce High-Performance Order Storage (HPOS).

= Free credits and credit packs =

The plugin is free and nothing in it is locked. Your customers always get the full builder with every sheet size and file format, and order emails and previews are always free.

The hosted service charges only for releasing the final print file, which it builds and stores on its own servers:

* Downloading the 300 DPI print files of a paid order, or having a link to them emailed, uses **1 credit per order**, whatever the sheet size and however many sheets the order has.
* Downloading the same order again is free.
* Every shop gets **3 free credits each calendar month**. Unused free credits do not roll over.
* Credit packs are one-time payments: **25 credits for $10**, **100 credits for $30** and **500 credits for $100**. Bought credits never expire.
* Free credits are always used before bought credits.

You can see your balance and buy packs in WooCommerce → GangSheet Builder.

== Installation ==

1. Make sure WooCommerce is installed and active.
2. In WordPress, go to Plugins → Add New Plugin, search for "Fijnhorst DTF Gang Sheet Builder", then click Install Now and Activate.
3. Go to WooCommerce → GangSheet Builder and choose your units, sheet sizes, prices, spacing and branding, then click Save changes. There is no key to enter: the shop registers itself with the hosted builder the first time it is needed.
4. Edit a simple product, tick GangSheet Builder in the General tab, and update the product.

== Frequently Asked Questions ==

= Do I need an account or key? =

No. The plugin registers your shop with the hosted builder automatically and stores a site token in your WordPress options. You never type a key.

= What does it cost? =

The plugin is free. Using the builder, receiving order emails and previews is free. Releasing the full-resolution print files of an order uses 1 credit. Every shop gets 3 free credits each month, and you can buy packs of 25 ($10), 100 ($30) or 500 ($100) credits. Bought credits never expire.

= Why are print files paid for? =

The 300 DPI print file is built on the hosted service's servers when an order is paid, and it stays there until you release it. The plugin never contains or hides it, and nothing in the plugin is locked.

= What happens when I run out of credits? =

The builder and your shop keep working, new orders still arrive and you still get the email with the preview. You can release the print files when your free credits come back on the 1st of the month, or buy a pack.

= Can I download a file again? =

Yes. Once an order is paid for with a credit, downloading or emailing its files again is free.

= Does checkout happen on your site? =

No. Customers pay in your own WooCommerce checkout with your own payment gateways. Fijnhorst never sees your customers' payment or address details.

= Which products can use the builder? =

WooCommerce simple products. Tick GangSheet Builder on each product that should open the builder.

= Can I use my own prices and sizes? =

Yes. You set every sheet size and price in WooCommerce → GangSheet Builder. Prices use your WooCommerce currency.

= Where do I get the print file? =

Open the paid order in WooCommerce. The "Gang sheet print files" box has buttons to download the 300 DPI PNG or PDF, or to email yourself a link to the file. The first of these uses 1 credit for the order.

= How long are the artwork and print files kept? =

Files for paid sheets are kept for 45 days and drafts for 7 days, then deleted automatically. Download the files you need before then.

= Does it work with HPOS? =

Yes. The plugin declares compatibility with WooCommerce High-Performance Order Storage.

== Screenshots ==

1. Settings: credit balance, Buy buttons, recent orders, units, sheet sizes, prices and branding.

== External services ==

This plugin relies on a hosted service to work. Please review what is sent and the linked terms and privacy policies.

= Fijnhorst hosted builder service (https://builder.fijnhorst.co.za) =

The gang sheet builder, sheet layout and pricing, print-file rendering (300 DPI PNG and PDF), storage of the print files and the credit balance all run on this hosted service, operated by Fijnhorst (South Africa). The service does this processing on its own servers. The plugin cannot work without it. The plugin contacts the service only in these situations:

* **Once, to register the shop (the first time the settings page is opened or the service is needed):** the site URL and the WordPress admin email address are sent. The service returns a site token, which is stored in your WordPress options. If the shop was registered before, the service confirms it by loading a one-time code from your site URL.
* **When a shopper clicks "Open GangSheet Builder":** the shop name, site URL, store currency and currency format, the configured sheet sizes and prices, spacing, margin, bleed, roll width, print-file format, auto-mirror setting, accent colour, builder theme and shop logo URL are sent to open a builder session. The builder then loads from builder.fijnhorst.co.za in a window on the product page, and the artwork the shopper uploads goes directly to the service.
* **When a shopper adds a finished sheet to the cart:** the signed sheet token and the site URL are sent to confirm the sheet and its price.
* **When an order containing a gang sheet is paid (processing or completed):** the site token, WooCommerce order ID, order status and the sheet IDs and tokens on that order are sent so the service can build and store the print file. The order email to the shop admin is sent by your own WordPress site.
* **When the shop owner opens the settings page, downloads or emails a print file:** the site token, and for files the order ID, sheet ID and file format, are sent to show the credit balance or to get a short-lived download link.
* **When the shop owner buys a credit pack:** the site token, the chosen pack and the address to return to are sent. The service opens a checkout on Polar (https://polar.sh), and Polar tells the service when the payment is complete. The plugin itself does not send data to Polar; on the checkout page you enter your details directly with Polar ([Polar terms](https://polar.sh/legal/terms), [Polar privacy policy](https://polar.sh/legal/privacy)).

No shopper names, email addresses, billing or shipping addresses, phone numbers or payment details are sent to the service. Uploaded artwork and print files are kept for 45 days for paid sheets and 7 days for drafts.

* Terms of Service: https://builder.fijnhorst.co.za/terms
* Privacy Policy: https://builder.fijnhorst.co.za/privacy

== Changelog ==

= 1.0.0 =
* First release on WordPress.org.

== Upgrade Notice ==

= 1.0.0 =
First release.
