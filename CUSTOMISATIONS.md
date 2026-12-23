# World Shading customisation map

## Editing locations
- Layout/content: existing Elementor documents and native WoodMart Header Builder/settings.
- Appearance: Woodmart Child > assets/css/src/. The numbered manifest preserves cascade order.
- Delivered appearance: assets/css/world-shading.css, embedded inline at the former Additional CSS hook priority. Build with `node tools/build-css.mjs` inside the child theme after editing source. Do not edit compiled CSS alone.
- Theme integration: woodmart-child/inc/theme-setup.php.
- Existing dependency delivery fixes: woodmart-child/inc/asset-delivery.php.
- Related-product matching: woodmart-child/inc/related-products.php.
- Extra behaviours: World Shading Custom > includes/features/.
- Category chooser and review-page JS: World Shading Custom > assets/js/. Delivered inline at their original hooks to preserve timing.
- Existing variation swatches, catalogue maintenance and preview classes: World Shading Custom > includes/class-*.php. Existing preview CSS remains plugin-owned.

## Published layouts and retained drafts
- Product layout 33001 is published. Its specifications, attribute icons and AJAX review pagination run on the public product layout.
- Shop layout 33040 remains a draft with guarded administrator preview.
- Checkout form 33098 and checkout content 33099 are published and selected through WoodMart's native layout builder. Restoring the prior layout selection restores its design. Preview submissions remain blocked.
- MPGS hosted redirect integration is in includes/features/mpgs-direct-redirect.php. Gateway credentials, payment verification and callbacks remain owned by Fingent/WooCommerce.

## Performance changes (26 October 2026, version 1.12.1)
- includes/features/performance-images.php: EWWW PNG WebP quality override and responsive gallery loading. No new frontend assets or requests.
- assets/js/performance-variation-images.js: small inline product-only bridge for native WooCommerce AJAX variation responses. Reuses EWWW's verified WebP fields only when its browser support test passes; other AJAX requests and variation price/stock data are untouched.
- EWWW native settings: WebP quality 85, preserve originals, existing backups and one lazy loader. Native bulk runs generate WebP copies without replacing attachment IDs.
- WoodMart parent updated from 8.6.4 to 8.6.5. Local Google Fonts enabled and cache rebuilt through native settings; global Albert Sans and Urbanist stored locally.
- Keep WooCommerce cache exclusions enabled for cart, checkout, order-pay and My Account.
- Temporary administrator audit code is excluded from this release. Read-only audit results and rollback source are saved outside installed packages.

## CSS source map
Performance follow-through (27 October 2026, version 1.12.2): canonical English/Arabic product pages bypass EWWW's JS lazy loader through its supported eio_do_lazyload filter. WordPress and gallery native loading remain, and JS WebP/variation rewriting stays active. Super Page Cache > Media > Native Lazy Load must stay Yes; its separate JS Lazy Load stays No. Other pages retain EWWW background-image lazy loading.

Version 1.12.4 adds a responsive product-cover preload through wp_preload_resources. It honors the existing gallery-cover override and EWWW's main-source gate and verified source-set mapping, with the same sizes string as the gallery. Native EWWW WebP quality is now 80; originals/backups remain preserved. Hosting opcode-cache capacity is provider-controlled; HostPapa ticket #1190588 requests investigation.

Version 1.12.5 makes the focused checkout's main page surface explicitly white, overriding the theme's page background. The separate pale grey order-summary panel and mobile summary retain their existing styling. Presentation only; checkout behavior is unchanged.

Versions 1.12.6–1.12.7 correct the product attribute table's collapsed-border padding and set the requested gap below its divider to 10px. Product reference CSS version 1.4.6.

Version 1.12.8 extends the existing admin-only text-swatch bulk helper to Thickness. Products > Attributes > Thickness > Configure terms now offers Enable text swatches and, after a backup exists, Restore previous text swatch settings. Only selected terms of the current allowlisted taxonomy are changed. Size retains its original action keys and backup; Thickness uses a separate backup. Original missing/disabled/enabled metadata is preserved before mutation. No new frontend assets, automatic policy for future terms, or variation/price changes.

Version 1.12.9 replaces that attribute-name restriction with dynamic discovery of WooCommerce global attributes. The generic class-text-swatch-bulk.php registers only for the current global-attribute terms screen, including attributes created later. Existing per-attribute action keys and backups are retained. Enable and restore remain explicit bulk operations on selected values; adding menu availability does not change any value automatically. No frontend scripts or queries added.

1. Foundation, currency and early home adjustments (legacy order retained).
2. Native homepage hero.
3. Homepage content and Arabic adjustments.
4. Shared product layout/delivery/purchase controls.
5. Shop draft carousel controls.
6. Refined header, sticky header, chooser and search popup.
7. Success notices.
8. Product draft specifications, brand, review cards, divider and attribute icons.

## Why older overrides remain
This migration preserves source order and output. Earlier experiments/overrides have not been blindly deleted. Remove an old rule only after checking all affected templates, breakpoints and language variants. Footer structure/styles already saved in Elementor remain there.

## Rollback
Before rollback, keep a copy of current files. Restore the previous child-theme ZIP and paste backups/additional.css back into Appearance > Customize > Additional CSS; save and purge cache. Restore the previous custom-plugin ZIP using Plugins > Add Plugin > Upload Plugin > Replace current. The original active plugin slug and child-theme slug are unchanged. No database content migration is required.

Backups live outside the installed packages. The two rollback ZIPs contain exactly the editor-visible files backed up before this change. They are custom-code backups, not a full database/media/server backup.
