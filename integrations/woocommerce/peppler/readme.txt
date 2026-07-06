=== Peppler for WooCommerce ===
Contributors: peppler
Requires at least: 6.0
Requires PHP: 7.4
WC requires at least: 7.0
Stable tag: 0.1.0
License: proprietary

Connect WooCommerce to Peppler: punch-out cart transfer and inbound PEPPOL / cXML purchase orders.

== Description ==

This plugin wires a WooCommerce shop to the Peppler service:

* **Punch-out** — when a buyer arrives from their procurement system, the shop
  enters punch-out mode and the cart shows a "Transfer cart to procurement
  system" button instead of normal checkout. The cart is sent to Peppler,
  which returns it to the procurement system in the right protocol
  (OCI / cXML / PEPPOL).
* **Inbound orders** — purchase orders the buyer sends back (PEPPOL Order or
  cXML OrderRequest) are pulled from Peppler and turned into WooCommerce
  orders automatically (hourly, or on demand).

Peppler generates and parses the documents; this plugin is just the WooCommerce-side mapper.

== Installation ==

1. Upload the `peppler` folder to `wp-content/plugins/` and activate it.
2. Go to **WooCommerce → Peppler** and enter your Peppler API base URL
   and API key (from your Peppler dashboard).
3. In Peppler, set your merchant **storefront URL** to this shop, and give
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
