=== PunchoutFrog for WooCommerce ===
Contributors: punchoutfrog
Requires at least: 6.0
Requires PHP: 7.4
WC requires at least: 7.0
Stable tag: 0.1.0
License: proprietary

Connect WooCommerce to PunchoutFrog: punch-out cart transfer and inbound PEPPOL / cXML purchase orders.

== Description ==

This plugin wires a WooCommerce shop to the PunchoutFrog service:

* **Punch-out** — when a buyer arrives from their procurement system, the shop
  enters punch-out mode and the cart shows a "Transfer cart to procurement
  system" button instead of normal checkout. The cart is sent to PunchoutFrog,
  which returns it to the procurement system in the right protocol
  (OCI / cXML / PEPPOL).
* **Inbound orders** — purchase orders the buyer sends back (PEPPOL Order or
  cXML OrderRequest) are pulled from PunchoutFrog and turned into WooCommerce
  orders automatically (hourly, or on demand).

PunchoutFrog generates and parses the documents; this plugin is just the WooCommerce-side mapper.

== Installation ==

1. Upload the `punchoutfrog` folder to `wp-content/plugins/` and activate it.
2. Go to **WooCommerce → PunchoutFrog** and enter your PunchoutFrog API base URL
   and API key (from your PunchoutFrog dashboard).
3. In PunchoutFrog, set your merchant **storefront URL** to this shop, and give
   the procurement system your per-merchant punch-out login URL.
4. (Optional) Set a default buyer name / org number for the OCI/PEPPOL "FROM"
   identity.

== Frequently Asked Questions ==

= Does it work with Shopify? =

No — this is the WooCommerce integration. Shopify needs a separate app because
its checkout is locked down.

= How are products matched on inbound orders? =

By SKU. Lines whose SKU has no matching product are recorded as an order note so
nothing is silently dropped.

== Changelog ==

= 0.1.0 =
* Initial reference integration: punch-out cart transfer + inbound order sync.
