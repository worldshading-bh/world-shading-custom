=== World Shading Custom ===
Contributors: World Shading
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.18.36
License: GPL-3.0-or-later

Small, modular store customizations for World Shading.

== Variation image swatches ==
Edit a variable product, open Product data > Attributes, expand Color (or
another global variation attribute), and tick "Use variation images as
swatches for this product". Click Save attributes.

Only the enabled product's single-product form is affected. Shop grids,
filters, quick views and the shared global attribute terms are unchanged.
The first enabled variation with its own assigned image supplies the swatch
for each attribute value. No assigned image means the native global swatch
is used. Wildcard variations do not provide a value-specific photo.

Uses WoodMart's native image markup, selection scripts, stock handling and
gallery behavior. Tested integration target: WoodMart 8.6.5 / WooCommerce
11.2.1, classic product editor. Requires WoodMart for frontend rendering.

The swatch module adds no frontend JavaScript, CSS, external services, scheduled jobs or new tables.

== Image delivery ==
The performance-images feature uses configured EWWW quality for PNG-to-WebP
delivery copies while retaining PNG originals. Gallery image sizes match the
responsive product layout; the first image keeps its native priority and later
slides use browser lazy loading. Zoom originals and attachment IDs are preserved.
Canonical English/Arabic product pages use native browser loading instead of
EWWW's additional JavaScript image observer. Other pages keep EWWW lazy loading.
The rendered product cover gets a responsive head preload matching EWWW's
validated WebP source set, allowing earlier discovery without duplicate sources.
Photo lookups are rebuilt once per affected product at the end of a catalogue
save request. Page views read the stored lookup and use existing thumbnail
sizes. Image swatches can naturally require additional thumbnail downloads.

After changing swatches, check the public page and refresh that product's
page cache if your cache integration has not already done so.

== Rollback ==
Untick the checkbox and Save attributes to restore the product's global
swatches, or deactivate this plugin to disable all its overrides. Refresh
the affected product page cache. Stored settings are retained on deactivation.
No prices, stock, variations, global swatch definitions or theme files are
modified by the plugin.

== Bulk Size text swatches ==
On Products > Attributes > Size > Configure terms, select the desired Size
terms, choose Enable text swatches from Bulk actions, and Apply. Screen Options
can increase the number displayed so the existing terms can be updated together.
Only pa_size / not_dropdown metadata changes. Names, slugs, variation settings,
colour and image data remain unchanged. Original values are backed up in one
non-autoloaded option. A second bulk action restores them for selected terms.
These administrative actions are not loaded on customer-facing requests.

== Changelog ==

= 1.18.36 =
* Show Sold out above Send Enquiry on out-of-stock simple product pages unless the product is marked enquiry only.

= 1.18.35 =
* Show Sold out beside the enquiry action only for a selected out-of-stock variation. Keep enquiry-only products free of stock messaging.

= 1.18.34 =
* Use one outlined question bubble for enquiry actions on product cards, product pages and the My Account dashboard.

= 1.18.33 =
* Share Enquire button and Sold out badge styles across WoodMart product cards, including homepage tabs, carousels and shop grids.

= 1.18.32 =
* Center the Enquire button and soften Sold out labels on shop and category cards.

= 1.18.31 =
* Stack the Default swatch type label above its dropdown in the attribute editor.

= 1.18.30 =
* Set the default WoodMart swatch style under Products > Attributes. Size uses Text swatch by default. Per-product variation images take priority.

= 1.18.29 =
* Use the native variable product selectors and gallery for whole-product enquiries.

= 1.18.28 =
* Align the mobile enquiry icon with the native cart corner.

= 1.18.27 =
* Show a compact enquiry icon in the corner of mobile shop cards.

= 1.18.26 =
* Keep the page in place when choosing a colour swatch for an enquiry.

= 1.18.25 =
* Preserve three decimal places when WooCommerce loads BHD order totals before the currency switcher finishes starting. The standalone Order Precision plugin can now be deactivated.

= 1.18.24 =
* Preview the product, selected specs and quantity in the enquiry dialog, with a primary send button.

= 1.18.23 =
* Support image swatches on enquiry-only products.

= 1.18.20 =
* Apply cart shipping address changes before rendering prices. Keep the VAT breakdown in checkout totals and omit repeated item labels.

= 1.18.19 =
* Correct the progress messages when sending an enquiry or verification code.

= 1.18.18 =
* Send enquiry now opens a dialog for optional notes and guest verification.
= 1.2.4 =
* Add opt-in administrator-only draft product layout previews for layout 32950
  and products 29990, 29982, 30044. Query parameter wsc_layout_preview=32950.
* Preview requires manage_options, manage_woocommerce and edit_post permissions.
* Draft remains unpublished; no layout conditions or product records are changed.
* Preview responses are private/no-cache and noindex. One local stylesheet loads
  only in authorized previews. Ordinary storefront requests do not load it.
* Native WooCommerce product query, swatches and selection scripts are retained.
= 1.1.0 =
* Add native bulk enable/restore actions for Size text swatches.
= 1.0.1 =
* Match WooCommerce's native checkbox sizing in the attribute editor.
= 1.0.0 =
* Per-product, per-attribute variation image swatch override for WoodMart.
