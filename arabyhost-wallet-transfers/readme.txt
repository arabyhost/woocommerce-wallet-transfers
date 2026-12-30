=== ArabyHost Wallet Transfers for WooCommerce ===
Contributors: arabyhost
Tags: woocommerce, payment gateway, egypt, mobile wallet, bank transfer
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Take Vodafone Cash, InstaPay and other Egyptian wallet transfers at checkout. The buyer uploads the receipt and you approve it from the order.

== Description ==

Many buyers in Egypt pay by sending money from their phone. This plugin adds that to your WooCommerce checkout without a payment company in between:

1. The buyer picks the wallet method and places the order. The order waits on hold.
2. The order page shows your numbers and the exact amount, with a copy button for each number.
3. The buyer transfers from their own app and uploads a picture of the transfer.
4. You get an e-mail. You check that the money really arrived, then press one button on the order.

= Ways to pay it knows =

* Vodafone Cash
* InstaPay: your address (name@instapay) and, if you like, the payment link made by the InstaPay app
* Orange Cash
* e& money (Etisalat Cash)
* WE Pay

Fill in the ones you use. The others stay hidden.

= What it does for the shop =

* Checks the numbers you type in the settings, so a wrong digit does not reach your buyers.
* Shows the pictures on the order, with "The money arrived" and "Ask for another picture".
* Warns you when the very same picture was already used on another order.
* Marks the orders whose receipt waits for you in the orders list.
* Puts the numbers and the amount in the "order on hold" e-mail.

= What it does not do =

It does not confirm transfers by itself. A picture can be edited, so look for the amount in your own wallet or bank app before you approve. If you need automatic confirmation, use a licensed payment company.

= Privacy =

Receipts show names and numbers, so they do not go to the media library. Each one is encrypted before it is written to the disk, with a key that is kept with its order, so the file by itself shows nothing. Only people who may edit orders can open the picture, from the order. Receipts are deleted with the order, and when WooCommerce erases the buyer's personal data. The plugin sends nothing to ArabyHost or to anyone else.

The names Vodafone Cash, InstaPay, Orange Cash, e& money and WE Pay belong to their owners. This plugin is not made or approved by them.

Works with the classic checkout, the block checkout and WooCommerce's high-performance order storage. Arabic is included.

== Installation ==

1. Install the plugin and activate it. WooCommerce has to be active.
2. Open WooCommerce > Settings > Payments > Wallet and InstaPay transfers.
3. Turn it on and fill in at least one number or InstaPay address.
4. Place a test order, upload any picture, and approve it from the order.

Your store currency has to be the Egyptian pound (EGP): these wallets take pounds only.

A guide with pictures is on our site in [English](https://arabyhost.com/en/guides/woocommerce-vodafone-cash-instapay/) and [Arabic](https://arabyhost.com/guides/woocommerce-vodafone-cash-instapay/).

== Frequently Asked Questions ==

= Why does the method not show at checkout? =

Either the store currency is not EGP, or no number is filled in yet. The settings page says which.

= Does it take a fee? =

No. The money goes from the buyer to your wallet or bank account directly. The wallet or the bank may charge its own transfer fee.

= My site runs on nginx. Are the receipts still private? =

Yes, and there is nothing to set up. Receipts are encrypted before they are written, so privacy does not depend on the web server: a file opened by its address is unreadable. On Apache and LiteSpeed the folder is closed by .htaccess as well.

= Where do buyers find the upload form again? =

In the e-mail they got after ordering, or on the order in My Account.

== Screenshots ==

1. On the buyer's phone: the exact amount, your numbers with a copy button, and the picture of the transfer.
2. At checkout: one choice for Vodafone Cash, InstaPay and the other wallets.
3. On the order: the picture of the transfer, with the button that approves it.
4. The settings: fill in the numbers you use, the others stay hidden.
5. The same order page in Arabic, from right to left.

== Changelog ==

= 1.2.0 =
* A clearer transfer box for the buyer: a mark beside each way to pay, bigger buttons on phones, and one box for the picture that shows what was picked before it is sent. A picture can also be dropped on it.

= 1.1.0 =
* Receipts are encrypted before they are written to the disk, so they are private on every web server without a rule of your own. Pictures taken by version 1.0 still open.

= 1.0.1 =
* Stores in two languages: a wpml-config.xml, so WPML and Polylang offer the title and description you typed for translation.

= 1.0.0 =
* First version.
