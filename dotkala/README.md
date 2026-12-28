# Dotkala

A classic WordPress theme for WooCommerce in the spirit of Woodmart: a conversion-focused
shop with a configurable header, mega menu, AJAX filtering, quick view, wishlist, compare,
variation swatches, sticky add-to-cart, a cart drawer and a dark mode toggle.

![Dotkala shop archive](screenshot.png)

- **Version:** 1.3.0 (release candidate)
- **Requires:** WordPress 6.2+, WooCommerce 7.4+, PHP 8.1+
- **Current validation:** WordPress 7.2 + WooCommerce 11.4.1 on PHP 8.6.1. Responsive admin,
  module landing pages and block cart flows checked locally. Full release gates remain open;
  see [release report](doc/RELEASE-1.3.0.md).
- **License:** GPL-2.0-or-later

## Install

1. Copy this folder into `wp-content/themes/dotkala` (or zip it and upload it under
   **Appearance → Themes → Add New**).
2. Activate **Dotkala**.
3. Install and activate **WooCommerce** and let it create the Shop, Cart, Checkout and My Account pages.
4. To use the starter storefront, activate **Elementor**, then open **Tools → Dotkala starter layouts**.
   The installer creates 11 pages and six reusable Elementor templates and assigns the homepage,
   commerce pages and dynamic layouts. It preserves existing content and reuses previously installed
   documents. Configure the shop menus under **Appearance → Menus**.

## First-run setup

- **Menus** — Appearance → Menus. The theme registers `Primary menu`, `Top bar menu`,
  `Footer menu` and `Mobile menu`.
- **Mega menu** — add the CSS class `mega-menu` to a top-level primary menu item
  (Screen Options → CSS Classes). Optionally add widgets to the **Mega menu** widget area
  to show a promo column beside the links.
- **Wishlist and Compare pages** — create two pages and assign the **Wishlist** and
  **Compare** page templates. The theme's header icons link to them.
- **Logo** — Customizer → Site Identity, or leave empty to use the site title.
- **Theme settings**: Dashboard > **Dotkala**. Search across settings with `Ctrl+K` (or `⌘K` on macOS); unsaved changes prompt before leaving a settings section. Design, header, shop, blog and footer settings save directly in the theme panel.
- **General settings**: set standard and Retina favicon images, configure the page preloader, and optionally convert WooCommerce notices into toasts with per-device position and duration, close controls, progress, pause, drag, Escape, and entrance/exit animation settings.
- **Elementor** — 88 Dotkala widgets cover store/product archives, single-product elements, cart/account/checkout, blog/posts, current-query archives, and marketplace landing pages. WooCommerce widgets register only when WooCommerce is active. New product/post collection queries are capped at 12 results; the configurable collection retains its 24-item cap. Archive results preserve native WordPress pagination. Horizontal product carousels use CSS scrolling.
- **Color swatches** — edit a product attribute term (Products → Attributes → configure terms);
  the term screen has a color and an image field (`dk_color` / `dk_image` term meta). Terms
  with a color render as swatches on the product page and in the filter sidebar.

## Dynamic Elementor layouts

In **Dotkala → Dynamic Elementor layouts**, assign published saved Elementor templates
to single products, the shop/product taxonomies, single posts, post archives, search results and the 404 page. Build these layouts
with Dotkala widgets. The **Shop Catalog and Filters** widget keeps the original shop
query, AJAX filters, ordering, pagination and mobile filter panel in one editable layout.
Product gallery, summary and tabs use native WooCommerce output and forms.

Choosing **Default theme layout** restores the native PHP design. Missing, draft,
password-protected or empty template documents fall back to that design automatically.
Local development utility `tools/design-dynamic-templates.php` creates five managed
templates and the 404 layout, backs up previous assignments and never overwrites unrelated templates.
Pass location names (for example `post_archive search`) to build only those layouts.
The **Current Archive and Search Results** widget uses the main WordPress query,
including taxonomy filters, search terms and pagination; it does not replace those results
with a new latest-posts query. Empty results retain the search/empty-state interface.

## Built-in modules

Bundled feature code lives under `inc/modules/` in purpose-based directories:
`course-management`, `product-management`, `access-management`, `login-sms`,
`store-features`, `domain-security`, `navigation` and `stories`. Existing options and
integration hooks remain compatible with earlier installs.

## Testing

The 1.1 integration was checked with a PHP syntax parser across all theme/module PHP files,
translation catalog coverage, and ZIP integrity. A live WordPress installation was not
available for end-to-end testing of the bundled modules. The checks below describe the
original 1.0 storefront validation.

Checked on a live install (WordPress + WooCommerce, SQLite) with sample products, categories,
a sale and a featured product:

- `php -l` on every PHP file, plus a scan of all theme code against a booted WordPress +
  WooCommerce runtime for calls to functions that do not exist.
- Every template: home, shop, product, product category, cart, checkout, my account, wishlist,
  compare, search (hit and miss), single post, 404 — correct status, no PHP warnings in the log.
- REST: `/shop` pagination, price range, category, on-sale, featured, search and both sort
  directions; `/products`; `/products/{id}/quick-view`; `/search`; `/compare`; `/wishlist`
  (guest `401`, signed-in save); `/newsletter` nonce check and its `429` rate limit.
- Cart flow: add to cart → `wc-ajax=get_refreshed_fragments` (`dk-cart-count`) → cart page →
  checkout.
- Layout rendered at 390 px and 1280 px.

Not covered: JavaScript interactions (quick view modal, cart drawer, live search, the block
Cart/Checkout pages) were checked at the API and markup level, not clicked through.

## Features

**Header and navigation**
- Three header layouts (classic, centered, minimal), sticky header, a configurable top bar
  with text, responsive imagery, rotating image slides, or a vertical text slider;
  device/context rules, delayed and sticky display, close persistence, CTA, phone, email
  and a secondary menu.
- Mega menu with optional promo widget column; accessible submenu toggles and keyboard support.
- Off-canvas mobile drawer, search overlay with live results.
- Dark mode toggle (remembered per visitor), back-to-top button.

**Shop**
- AJAX filters: price range, categories, tags, attributes (including color swatches),
  on-sale and in-stock, with sort, grid/list toggle and paginated results that update
  without a reload.
- Product cards with sale/new/out-of-stock badges, star ratings, second image on hover,
  quick view, wishlist and compare buttons.
- Quick view modal, sticky add-to-cart bar on product pages, countdown for scheduled sales,
  trust badges under the add-to-cart button, related products.
- Product video and size guide tabs, configured per product in WooCommerce's General product data.
- Select related products under **Product data → Linked products**. An empty selection uses WooCommerce's automatic recommendations.

**Cart and checkout**
- Slide-out cart drawer with quantity, subtotal and free-shipping progress.
- AJAX add-to-cart and cart fragment updates (`dk-cart-count`, mini cart inner).
- **Save for later** is enabled in **Dotkala → Store features → Cart**. Shoppers can move simple products and individual variations between the cart and a list for the current WooCommerce session. Restoring an item uses the original quantity and runs WooCommerce's current purchasing and stock checks.

**Shopper lists**
- Wishlist and compare pages (guests: cookie-backed; signed-in shoppers: saved to user meta
  and synced through the REST API). Compare renders a side-by-side attribute table for up to
  four products.

**Content**
- Blog grid/list layouts, sidebar templates, comments, search, 404 page, footer with newsletter
  form and four configurable columns, RTL stylesheet, editor styles, translation-ready.

## Design system

All colors, container width and corner radius come from CSS custom properties written by the
Customizer (`inc/customizer.php`). Defaults live in `dotkala_defaults()` in
`inc/template-tags.php`:

| Option | Default |
| --- | --- |
| Accent / hover | `#14764f` / `#0f5c3d` |
| Body text | `#22252a` |
| Container width | 1240 px |
| Corner radius | 10 px |
| Products per row / page | 4 / 12 |

## REST API

The theme's JavaScript talks to a small read-mostly API under `dotkala/v1`. The contract is
`openapi.yaml`; error bodies use the WordPress shape
`{"code", "message", "data": {"status"}}`.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/wp-json/dotkala/v1/shop` | Filtered, paginated product grid |
| GET | `/wp-json/dotkala/v1/products?ids=` | Product cards by id |
| GET | `/wp-json/dotkala/v1/products/{id}/quick-view` | Quick view panel |
| GET | `/wp-json/dotkala/v1/search?q=` | Live search results |
| GET | `/wp-json/dotkala/v1/compare?ids=` | Comparison table |
| GET/POST | `/wp-json/dotkala/v1/wishlist` | Read / save wishlist |
| POST | `/wp-json/dotkala/v1/newsletter` | Newsletter signup |

Examples (replace `https://example.com` with your site):

```bash
# Shop: page 2, in category 12, filtered to black, sorted by price
curl "https://example.com/wp-json/dotkala/v1/shop?page=2&categories=12&attrs%5Bpa_color%5D=black&orderby=price"

# Cards for three products
curl "https://example.com/wp-json/dotkala/v1/products?ids=31,44,57"

# Quick view for product 31
curl "https://example.com/wp-json/dotkala/v1/products/31/quick-view"

# Live search
curl "https://example.com/wp-json/dotkala/v1/search?q=sofa"

# Comparison table
curl "https://example.com/wp-json/dotkala/v1/compare?ids=31,44"

# Wishlist of the current visitor (send the session cookie for signed-in users)
curl "https://example.com/wp-json/dotkala/v1/wishlist"

# Save a wishlist (needs a logged-in session and the wp_rest nonce)
curl -X POST "https://example.com/wp-json/dotkala/v1/wishlist" \
  -H "Content-Type: application/json" \
  -H "X-WP-Nonce: $WP_REST_NONCE" \
  -b "wordpress_logged_in_<hash>=<session>" \
  -d '{"ids":[31,44,57]}'

# Newsletter signup (nonce is printed on any page as dotkalaData.nonce)
curl -X POST "https://example.com/wp-json/dotkala/v1/newsletter" \
  -H "Content-Type: application/json" \
  -H "X-WP-Nonce: $WP_REST_NONCE" \
  -d '{"email":"shopper@example.com"}'
```

Notes:

- **Reads are public.** Writes require `X-WP-Nonce` (the nonce is localized as
  `dotkalaData.nonce`); the wishlist save additionally requires a signed-in user and returns
  `401` otherwise.
- **Rate limit:** the newsletter endpoint accepts 5 attempts per IP per 10 minutes, then
  returns `429`.
- **Storage:** subscribers are stored in the `dotkala_subscribers` option; guest wishlists and
  compare lists live in the cookies `dotkala_wishlist` / `dotkala_compare`.
- The filter sidebar and quick view require JavaScript; without it, the standard WooCommerce
  shop archive and pagination still work.

### Versioning

Routes live under `/dotkala/v1`. Changes within v1 are additive only (new optional
parameters, new response fields); breaking changes ship under a new namespace path.

## Extending

- `dotkala_new_product_days` (filter, default 30) sets how long a product shows the "New" badge.
- `dotkala_product_badges` (filter) receives the badge array and the product.
- `dotkala_newsletter_subscribed` (action) fires after a successful signup.
- Wishlist/compare lists re-render on the `dk:list-changed` DOM event.

## Bundled modules

Dotkala bundles eight first-party features under `inc/modules`: course management, product
management, access control, login and SMS, store tools, domain security, navigation, and stories.
Their code, admin screens, and frontend integrations ship with the theme; they are not loaded from
a separate plugin installation. Feature screens are rendered inside the **Dotkala** settings
interface, with AJAX navigation and form submission.

The public settings routes use Dotkala names (`dotkala-course-management`,
`dotkala-product-management`, `dotkala-access-management`, `dotkala-login-sms`,
`dotkala-store-tools`, `dotkala-domain-security`, `dotkala-navigation`, and `dotkala-stories`).
Old route aliases and internal identifiers remain supported to preserve existing bookmarks,
settings, database records, and content. On the first admin visit, matching standalone copies are
deactivated while their saved options and database data remain. ReadyStudio is the developer;
Dotkala is the product brand.

The theme loads bundled features during `init` and runs the required data setup once
per theme version. WooCommerce is required for the store and product manager features; Elementor
is optional for the integrations that use it. The theme requires PHP 8.1 because the Stories
module does.

The core theme has an English source catalog and a complete Persian `fa_IR` catalog in
`languages/`. Run `python scripts/build-translations.py` from the repository root to regenerate
the catalogs (requires `polib`). ReadyStudio is the developer; Dotkala is the product brand.
Existing technical identifiers and storage keys remain stable to preserve compatibility.
