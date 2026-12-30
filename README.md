# Wallet Transfers for WooCommerce

Take **Vodafone Cash**, **InstaPay**, **Orange Cash**, **e& money** and **WE Pay** transfers in a WooCommerce store. The buyer sees your number and the exact amount, uploads a picture of the transfer, and you approve it from the order. No payment company in between, no fee, no account to open.

[![Tests](https://github.com/arabyhost/woocommerce-wallet-transfers/actions/workflows/tests.yml/badge.svg)](https://github.com/arabyhost/woocommerce-wallet-transfers/actions/workflows/tests.yml)

<p>
  <img src="docs/order-page.png" width="230" alt="The order page on a phone: the amount, a Vodafone Cash number and an InstaPay address with copy buttons, and the upload form">
  <img src="docs/order-page-arabic.png" width="230" alt="The same order page in Arabic">
  <img src="docs/receipt-on-the-order.png" width="230" alt="The receipt on the order in the store's dashboard, with the buttons The money arrived and Ask for another picture">
</p>

## How an order goes

1. The buyer picks the wallet method at checkout. The order waits **on hold**.
2. The order page and the e-mail show your numbers and the amount.
3. The buyer transfers from their own app and uploads a picture (JPG, PNG or WebP, up to 5 MB).
4. You get an e-mail, check that the money arrived, and press **The money arrived**. The order becomes paid.

If a picture is not clear, press **Ask for another picture**: the buyer gets a note by e-mail and can send a new one.

## Install

1. In WordPress open **Plugins > Add New Plugin** and search for `ArabyHost Wallet Transfers`, then install and activate it. It is on [WordPress.org](https://wordpress.org/plugins/arabyhost-wallet-transfers/).
2. Or download `arabyhost-wallet-transfers.zip` from the [latest release](https://github.com/arabyhost/woocommerce-wallet-transfers/releases/latest) and use **Upload Plugin**. This copy has the Arabic texts inside.
3. Open **WooCommerce > Settings > Payments > Wallet and InstaPay transfers**, turn it on and fill in at least one number.

Needs WordPress 6.4, WooCommerce 8.2 and PHP 7.4 or newer, and a store that sells in Egyptian pounds. Works with the classic checkout, the block checkout and high-performance order storage. Arabic is included.

## What it takes care of

- **Wrong numbers.** The settings refuse a number that is not an Egyptian mobile number, or an InstaPay address that is not one.
- **The same receipt twice.** If the very same picture was used on another order, the order screen says so and names that order.
- **Private pictures.** Receipts never go to the media library. Each one is encrypted before it is written to the disk, with a key kept with its order, so the file by itself shows nothing on any web server. Only people who may edit orders can open the picture. They go when the order is deleted or the buyer's personal data is erased.
- **Files that are not pictures.** The type is read from the file itself, not from its name.
- **A store in two languages.** Our texts follow the page's language. The title and description you type yourself are named in [`wpml-config.xml`](arabyhost-wallet-transfers/wpml-config.xml), so WPML and Polylang can translate them; the wallet numbers stay as typed.

It does **not** confirm transfers by itself: a picture can be edited, so look for the amount in your own wallet or bank app first.

## بالعربي

إضافة مجانية لووكومرس تستقبل تحويلات **فودافون كاش** و**إنستاباي** وأورنج كاش واتصالات كاش ووي باي: يظهر للمشتري رقمك والمبلغ بالضبط، ويرفع صورة التحويل، وأنت توافق عليها من صفحة الطلب. دون عمولة ودون شركة وسيطة. نصوصها العربية جاهزة داخل الإضافة.

## Tests

Every change runs on WordPress 6.4, 6.8 and the latest version, with WooCommerce 8.2, 10.0 and the latest version, on PHP 7.4, 8.2 and 8.4, including a real upload over HTTP, and a store in Arabic and English with Polylang. A real browser then buys, uploads and approves in English and in Arabic: see [`tests/`](tests).

## Who makes it

[ArabyHost](https://arabyhost.com/en/woocommerce/), a web host for Egypt and the Arab world whose own customers pay by Vodafone Cash and InstaPay. Questions: support@arabyhost.com, or open an issue.

The names Vodafone Cash, InstaPay, Orange Cash, e& money and WE Pay belong to their owners, who do not make or approve this plugin.

Licence: GPL-2.0-or-later.
