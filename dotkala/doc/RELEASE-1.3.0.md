# Dotkala 1.3.0 — Release candidate

Date: 2026-12-21. This package is a review candidate; marketplace release is not certified.

Implemented:
- Locally served Sorkhab variable YekanBakh and Inter foundations, scoped tokens and admin controls.
- Theme setting selects retain native form values and support keyboard navigation, disabled options, search and dynamic page replacement.
- Inputs, textarea, checkbox, radio, switches, buttons and focus states share reference dimensions.
- Fixed action field shadowing the form URL, incorrect failure after successful save, and execution of JSON script data during AJAX navigation.
- WordPress notice anchor prevents notices breaking the dashboard header.
- Catalog-driven storefront home with category links, search, sale/latest collections and honest empty state.
- Correct fallback menu classes, constrained landing width and mobile navigation accent; removed hardcoded unsupported payment badges.

Validation:
- PHP syntax: 920 existing files passed; added landing and changed enqueue/dashboard files separately passed.
- JavaScript syntax passed for both adapters.
- Authenticated live browser: six admin views at 1440/768/390, no document overflow, keyboard combobox open/close, successful settings save and no page errors.
- Home/shop/cart/account routes rendered. Populated landing tested at desktop/mobile with a temporary virtual product. Single product add-to-cart control exists; cart counter and checkout total reflected the item. Temporary product removed afterwards.
- Initial block-cart product assertion ran before React hydration. A dedicated integration test now waits for rendered line items and passes cart quantity update, checkout summary and removal. No order was placed and no payment was tested.

Local environment:
- Previously active theme was Twenty Twenty-Five. Dotkala is now active.
- WooCommerce 11.4.1 installed and activated through the WordPress plugin API.
- No payment method is configured.

Release blockers / remaining scope:
- Complete actual gateway success/failure and shipping rules. Basic cart, variable/unavailable products, coupons, local refund/stock and zero-total guest/customer order submission are covered by the follow-up tests below.
- Verify redistribution rights for the reference fonts and all existing bundled modules/icons; source URLs alone do not establish licensing.
- Full regression of the eight bundled modules and Elementor, accessibility and browser coverage, translation completeness and marketplace-specific requirements.
- Screenshots are in the local temporary directory dotkala-review; they are not marketplace demo content.
- New Persian landing strings require extraction into translation catalogs before multilingual publication.

Run UI checks (requires local Chrome and Playwright): set DOTKALA_PASSWORD and optionally DOTKALA_USER in the environment, then run node tests/ui.cjs. No credentials are included in the archive. Tests require the local site at http://localhost/ifusion/.

Follow-up verification (RC2):
- Fixed frontend locale loading: the theme-specific MO file was previously loaded only in admin. Persian storefront labels now use the existing catalog. Compiled 516 entries including the new welcome/footer copy.
- Static front pages now preserve normal page content and page-builder rendering instead of falling back to a blog archive.
- All eight bundled module landing pages passed HTTP/render and JavaScript checks at 1440 and 390 pixels. Domain table overflow was reproduced and corrected with scoped table/card sizing. No domain blocking or module data mutations were performed.
- Mobile admin navigation is a horizontal scroll strip so forms appear without a full screen of sidebar links.
- Re-ran the 18 admin view checks, keyboard select/save test and storefront route checks after changes: passed with no runtime errors.
- Dedicated `tests/commerce.cjs` creates marked local-only temporary products, checks desktop/mobile home, product, hydrated cart, quantity updates, checkout summary and removal; always cleans up fixtures. Passed. It does not submit orders.
- Module tests cover landing-page rendering, not all module workflows, external providers or Elementor.
- Actual runtime: WordPress 7.2, WooCommerce 11.4.1, PHP 8.6.1.

Follow-up verification (RC3):
- Expanded the live commerce fixture with a variable product (two sizes) and an unavailable product. All marked fixture products are removed in finally; the fixture manifest is absent after the run.
- Fixed variable-product quick view: the variation script now loads when quick view is enabled, including catalog/home pages. Fixed the delegated quick-view click selector so dialog content and the details link are not intercepted as triggers.
- Live browser test passed variable selection in quick view, details navigation, variable purchase carrying the selected size into the cart and unavailable product purchase prevention, in addition to the previous cart checks.
- Quantity tests now await the Store API response, rather than treating an optimistic input change as persistence.
- WooCommerce coming-soon mode was found during guest testing. The fixture snapshots/restores it; the local site's preview is explicitly enabled after testing. This changes only the localhost preview, not any remote store.
- Added CLI-only `tests/orders.php`. With outgoing HTTP/email disabled for that process, order/coupon total, stock reduction and refund restocking passed with the theme loaded. Test orders, refunds, coupon and product were deleted. This is server integration coverage and does not prove a gateway payment or browser checkout submission.
- Removed fixed shipping/returns promises from single products. Merchants can set three service messages in Shop settings; empty messages render no badges. Added Persian labels and compiled 519 translation entries.
- Frontend base input weight is 325, button weight 450, default radius 8. Main call-to-action hover and script cache invalidation aligned with updated assets.
- Re-ran authenticated admin/responsive and storefront routes after these changes: passed, no browser runtime errors.

Remaining release gates are unchanged where not explicitly covered above: actual payment success/failure, shipping rules, full guest/account checkout submission, complete module and Elementor workflows, asset redistribution clearance and marketplace requirements. The RC package must not be advertised as fully certified.

Follow-up verification (RC4):
- Installed/activated Elementor 4.4.4 locally for compatibility verification.
- Found and fixed a real HTTP 500 when Elementor instantiated library widgets from saved document data: the constructor accepted a custom registration signature instead of correctly handling Elementor's runtime ($data, $args) signature. The fixed constructor resolves the catalog configuration from widgetType for document instances.
- `tests/elementor.php` passes registration, controls and document-instance settings for all 73 Dotkala widget types.
- A temporary page containing Hero, categories, product collection, product search, account login and blog grid renders in a real browser at 1440 and 390 pixels. Temporary pages/products are cleaned up.
- Elementor widget colors, local typography, medium button dimensions and default gradients now follow the shared design system. Fixed Hero background control precedence; verified chosen color replaces the default gradient. Fixed the 42px desktop/44px mobile Hero control to the required 40px height with 12px radius, 14px type and weight 450.
- Product search submit buttons now receive the shared button style; block-editor typography loads the local variable fonts instead of the former system/Roboto stack.
- Expanded commerce browser tests passed live search results and wishlist/compare contents after reload, as well as the existing commerce interactions. The first expanded run passed before adding strict visual assertions; those assertions found the Hero height mismatch. After correction, the targeted `tests/elementor-ui.cjs` passed all visual/layout assertions with no browser errors.
- This is six-widget frontend rendering plus lifecycle coverage for 73 types. It is not proof that every editor interaction or every module workflow is complete.

Useful commands:
- php tests/elementor.php
- node tests/elementor-ui.cjs (Playwright/Chrome required)
- node tests/commerce.cjs
- python tests/package.py ../dotkala-releases/dotkala-1.3.0-rc4.zip

Follow-up verification (RC5):
- Unified opener tracking for search, mini-cart, mobile drawer and quick-view modal. Async loading/content replacement no longer overwrites the original opener.
- Tab and Shift+Tab now cycle within the active dialog, including initial panel focus. Escape closes the top active dialog, resets expanded states and restores focus. Scroll locking is retained while another dialog remains open.
- Search's deferred initial focus no longer fires after the overlay closes.
- Live search aborts the prior request immediately when input changes and ignores results for an outdated query, including when a query is cleared.
- Closing quick view during a pending request aborts that request; a delayed response cannot reopen the dismissed modal or display a cancellation error.
- `tests/dialogs.cjs` passed keyboard wrapping, Escape, opener restoration, scroll unlocking, focus preservation through quick-view loading and cancellation/stale-search cases using delayed real server responses.
- Full expanded `tests/commerce.cjs` passed after the dialog changes: catalog, search, visitor lists after reload, quick view, variable/unavailable products, block cart updates/checkout summary/removal and Elementor fixture checks.
- Changed JavaScript and search template syntax checks passed. No fixture manifest remains after cleanup.
- This adds targeted keyboard interaction coverage; it is not a claim of a complete WCAG audit.

Follow-up verification (RC6):
- Added repeatable browser order-submission tests, not just checkout-page rendering. Both guest and temporary signed-in customer flows reached the order-received page and produced a tagged zero-total order with the expected customer ownership/status.
- A 100% coupon is restricted to the temporary product and used once. These tests exercise free-order checkout, not a payment gateway or transaction settlement.
- A localhost-only temporary MU guard is scoped to the fixture cookie. It suppresses WordPress mail/HTTP and disables deferred transactional mail during these test requests. No commercial gateway is configured or invoked.
- Cleanup restores the guest-checkout option and removes the temporary customer, coupon, orders, products/pages, transient, manifests and MU guard. Post-run audit: marked users 0, marked posts 0, marked orders 0; both manifests and the MU guard absent.
- Visual inspection found the optional fixed navigation covering mobile billing fields. It is now hidden on cart/checkout/confirmation pages.
- Added scoped block-checkout controls: labels above fields, medium inputs/selects at 40px with radius 8 and weight 325; checkbox 16x16 with radius 4 and a visible selected mark; primary checkout action 40px with radius 12 and weight 450. Native React controls and validation remain functional.
- Browser assertions confirmed those dimensions, checkbox selection and the absence of the navigation overlay. Final guest and customer submissions both passed after the style changes. Screenshots are saved under the local temporary dotkala-review folder.
- PHP/JavaScript syntax checks passed for the added fixtures, guard, checkout test and enqueue changes.

Commands:
- node tests/checkout.cjs
- PowerShell: $env:DOTKALA_CUSTOMER_CHECKOUT='1'; node tests/checkout.cjs

Still not certified: real gateway success/failure, shipping configuration/carrier integration, full module/editor workflows, formal accessibility/browser coverage and redistribution rights. The local free-order tests do not substitute for those release gates.

Follow-up verification (RC7 / expanded scope):
- Physical-product checkout tested with temporary native WooCommerce flat-rate and coupon-required free shipping methods. Switching rates persisted the expected 25000/0 shipping totals; the submitted order retained the selected free-shipping method and destination. The temporary zone/method settings were deleted and the original zone ordering restored. Existing zone count remains one.
- User expanded scope to full Parskala/Bakala capability parity, internal icons throughout theme code, and all pages built with completed theme Elementor widgets. This is tracked in the working-tree doc/FEATURE-PARITY-PLAN.md and remains incomplete.
- Authenticated observation of the Nuteh theme-options page succeeded. Only login was submitted; subsequent mutation requests were blocked. No remote settings or content was changed.
- Created a machine-readable inventory of the user-supplied Parskala control reference. It preserves group/tab/source lines and explicitly records the 3278 extracted rows versus the reference author's 3275 count; the discrepancy is unresolved.
- Replaced the 34 shared frontend icon definitions with fixed mappings to the internal icon pack. Dynamic JavaScript plus/minus/close icons are localized from that same helper rather than separate drawn SVG paths. Remaining module/control/editor icons are still to audit.
- Added service-grid, FAQ and order-tracking widgets. All 76 widget types pass Elementor controls/document-instance checks.
- Built managed local Elementor Home, FAQ and Order Tracking pages using theme widgets. Existing unrelated pages were not overwritten; prior homepage selection was backed up. Tested all three at 1440 and 390 for rendering/overflow, home heading structure, icon provenance, keyboard FAQ expansion and native tracking form presence.
- PHP syntax passed for the new widgets, page-design utility and page template. Dialog/cancellation browser regression passed after icon changes.
- Package generation now excludes private reference documents, capability inventories and authenticated-site screenshots from the marketplace archive. They remain available in the working tree for development.
- This is an intermediate candidate, not full feature parity or a completed marketplace release.

Follow-up verification (RC8):
- Added theme widgets for Wishlist, Compare, complete WooCommerce Customer Account, editorial content and store contact. The account widget retains native endpoint/login/account behavior; contact values come from configured store options rather than invented details.
- Cart/checkout Elementor widgets preserve the site's canonical WooCommerce block markup and render the native block applications. The stored post content also preserves native block asset detection. Classic stores retain shortcode fallback.
- Built 11 managed Elementor pages: home, FAQ, tracking, wishlist, comparison, account, cart, checkout, blog, about and contact. Existing unrelated source pages were retained. Original WooCommerce page IDs and menu locations were backed up before assigning the managed pages.
- Created primary/mobile/footer navigation linking the managed pages. Page generation clears only each managed page's generated Elementor CSS and retains prior page revisions.
- Ten designed pages passed rendering/overflow checks at 1440 and 390 pixels. Checkout passed separate guest and temporary customer zero-total submissions through confirmation on the new Elementor page IDs.
- The full commerce browser suite passed after the page changes, including native block cart and checkout summary, variable/out-of-stock products, search, lists, quick view and the six-widget Elementor fixture.
- All 81 widget types passed controls/document-instance checks; their widget-palette icons now use internal-pack CSS masks. Elementor's own platform/control icons and remaining module interfaces are separate outstanding audit items.
- Service-grid links now honor Elementor's external/nofollow link settings. Added Persian strings for the new widget titles/FAQ controls; compiled 527 entries.
- Post-test audit: marked users, posts and orders all zero. PHP syntax checks passed for the changed render helpers, widgets and page-design tool.
- Dynamic shop/product/post templates, all competitor capability mappings and remaining release gates are still incomplete.

Follow-up verification (RC10):

- Implemented save for later in the Store features cart settings. The shopper's WooCommerce session stores only product, variation and quantity. Returning an item rechecks current restrictions. Local Chrome tests cover classic and Elementor Block carts, removing the last cart line, stock limits, direct POST protection and isolation between guest sessions.
- Added selected related products to the WooCommerce Linked Products panel. Native templates and Dotkala widget queries use the same selection. Local regression checks covered hidden/search-only products, duplicate and self-selection, and automatic fallback. Fixed invalid autosave calls in product extras and four bundled module files.
- Built and verified the editable Elementor 404 layout. Correct HTTP 404 status, the heading and a native WordPress search form were checked at 1440 and 390 pixels. The search widget now works without a single-post context.
- Rechecked 88 registered widget types on Elementor 4.4.4, twenty-two page renders at two screen widths, the commerce browser suite and guest checkout with a restricted full-discount coupon.
- The marketplace-style footer's newsletter button now renders an internal pack icon with an accessible text label. Store module status badges also use the internal pack.
- The publisher confirmed permission to include YekanBakh. Keep private reference docs, working scripts and browser evidence out of the installation ZIP.
- Added **Tools → Dotkala starter layouts** with 11 pages and six reusable Elementor templates. The local installer test verified URL relocation, Cart block retention, assignment, and reuse without overwriting an Elementor edit. The browser test checked the installer form, nonce validation and the success screen. The demo builds from bundled layouts and the site's own catalog.
- This build remains an internal candidate while remaining competitor functionality, full icon and widget audits, a fresh-install marketplace check and real provider tests are in progress.
