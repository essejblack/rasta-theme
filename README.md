# Rasta — free WooCommerce theme for Persian & English stores

**Rasta** (راستا) is a free, open-source (GPL-2.0+) WordPress theme plus companion plugin that brings the features Iranian shops usually pay for in premium themes: SMS login, wallet, cashback, customer club, ticketing, invoices, SMS order notifications, delivery scheduling — fully RTL, in English and Persian, built for Elementor.

| | |
|---|---|
| `themes/rasta` | The theme: drag-and-drop header builder (desktop + mobile, per-page conditions), 3 header presets, page title bar & breadcrumbs, blog layouts, shop/product options (load more, infinite scroll, grid/list, sticky add-to-cart, side gallery, accordion tabs, mini-cart drawer), ~65 Customizer options (colours, typography, custom font, layout), bundled Vazirmatn font |
| `plugins/rasta-core` | The features (each can be switched off): see below |

## Features

- **ورود و ثبت‌نام پیامکی / SMS login & sign-up** — one-time code, auto-registration, rate-limited and hashed. Shortcode `[rasta_otp_login]`, Elementor widget, or replaces the My Account login.
- **کیف پول / Wallet** — balance & history in My Account, top-up through any gateway, “Pay with wallet” gateway (classic + block checkout), manual credit/debit by admins.
- **کش‌بک / Cashback** — X % of completed orders back to the wallet, with minimum and cap; reversed on refund.
- **باشگاه مشتریان / Customer club** — points, Bronze/Silver/Gold levels, convert points to wallet credit.
- **سیستم تیکتینگ / Ticketing** — departments, priorities, linked orders, staff replies in wp-admin, 👍/👎 feedback, SMS + e-mail alerts.
- **فاکتور، پیش‌فاکتور، برچسب پستی / Invoices** — printable invoice, pro-forma (from cart or order) and shipping label; guests need the order key.
- **پیامک سفارش / Order SMS** — template per order status, admin alert, tracking-code SMS.
- **کد رهگیری / Tracking code** and **زمان‌بندی ارسال / Delivery schedule** at checkout (Jalali dates).
- **Persian WooCommerce** — Toman currency, Jalali dates.
- **Elementor** — widgets (Products grid, Promo banner, Amazing offers with countdown, SMS login) and a header/footer builder (design a layout with Elementor, pick it in the Customizer).
- **Shop extras** — wishlist, compare, quick view, variation swatches (colour/image/button), product labels, frequently bought together, recently viewed, back-in-stock waitlist (SMS/e-mail), free gifts, abandoned-cart SMS, estimated delivery date, live search with categories, SKU and posts.
- **Layouts builder** — Elementor/HTML templates for header, footer, single product, product archive, product card, cart, checkout, thank-you, account, blog, post, portfolio and project, applied by display conditions (include/exclude, by category, tag, product type, IDs, login state…). Template parts as widgets or `[rasta_part name="…"]`; reusable `[rasta_block id="…"]`.
- **Mega menu** (HTML-block panels, icons, badges), **sliders**, **portfolio** (filterable grid, project details), **popups** (promo, cookie notice, age gate), **maintenance mode**, **custom code**, **performance tweaks**, **white label**, settings **import / export / reset**, setup checklist and system status.
- **Demos** — one-click Shop, Company and Portfolio demos in the site’s language.
- SMS providers: Kavenegar, Melipayamak, and a log-only driver for testing. Add more with the `rasta_sms_drivers` filter.

## Install

1. Requirements: WordPress 6.5+, PHP 7.4+, WooCommerce 8+ (for shop features), Elementor (free) recommended.
   - **Elementor: most compatible version is 4.4.1** (latest release, the version every demo and widget was tested on). Minimum 3.5.0 (the `elementor/widgets/register` API). *Rasta → Dashboard → System status* shows whether your installed version matches.
2. Copy `themes/rasta` to `wp-content/themes/` and `plugins/rasta-core` to `wp-content/plugins/`.
3. Activate the theme and the **Rasta Core** plugin.
4. **Rasta → Settings**: choose modules and the SMS provider. **Rasta → Demos**: import a demo.
5. If your checkout page uses the Checkout block, use the one-click switch to the classic checkout shown in the admin notice (needed for delivery scheduling and most Iranian gateways).


## Not included (on purpose)

Rasta is an independent project inspired by the *feature set* of commercial themes. It contains no code, design, demo content or branding from any of them, and ships no premium plugins or commercially licensed fonts.

## Changelog

### 1.4.1 (Rasta Core)
- Content made with WoodMart: weight/size choices WoodMart showed as buttons, colours or images (its per-term settings) now show as Rasta swatches; the chosen variation's price appears in the "Product price" widget, as on WoodMart; the product info table updates weight when a variation is chosen; the product meta widget's "show brand" switch also hides WooCommerce Brands' line; product cards keep their add-to-cart button for WoodMart's "standard" hover; Elementor Pro's related-products widget shows a card carousel when WoodMart's related view was "slider".
- Swatches: new filters `rasta_swatch_style` and `rasta_swatch_term_value` let other data sources choose the style and supply colours/images. Elementor's site-wide button style no longer turns swatches into grey pills.

### 1.4.0
- Content made with WoodMart (new module, off by default): for shops switching from WoodMart. Pages, HTML blocks, layouts (with their display conditions), slides and mega menus saved with WoodMart show with Rasta's own markup and styles, without converting anything in the database. 31 Elementor widgets read the saved settings (titles, images, menu lists, products grid/carousel and tabs, categories, shop archive, single product, cart and checkout parts). The module is interoperability only: it reads WoodMart's stored data and contains none of its code or design.
- Rasta → Switch from WoodMart: copies the header (into the header builder), menu locations, logo, footer, colours, shop sidebar widgets and custom CSS into Rasta once; each step can be chosen, and an Undo button restores the previous values.
- Header builder: a "Card style" section option (rounded box with shadow), and a section with content in only one column now uses the full width.
- Layouts: new filters `rasta_layouts`, `rasta_layout_post_types`, `rasta_layout_html`, `rasta_layout_for` and `rasta_mega` let other plugins add their own blocks, layouts and mega-menu data.

### 1.3.0
- SMS campaigns (new module): sales (send once), smart (keeps picking up new matching customers) and yearly occasion campaigns; audiences by orders, recency, spend, category or never-ordered; a queued sending engine every 5 minutes with batch size, retries, expiry and requeue; customers can opt out in My Account.
- Manual invoices & billing (new module): invoices and pro-forma invoices with rows, tax and discount, partial payments, due dates with SMS/email reminders, customer balances, CSV export, a customer view protected by a key, online payment through WooCommerce, and auto-issue for paid orders.
- AI: automatic replies to approved reviews, AI summaries of long product descriptions and blog posts, and a chatbot (store context, matching products, ready questions, per-IP limit).
- Google login and reCAPTCHA v2 (login, register, lost password, first SMS code request).
- Header builder: per-section settings (hide, background, minimum height), a live front-end preview of unsaved changes, and per-element settings: a second Text, Button, Contact info or HTML block gets its own content.
- Fixes found by testing with WooCommerce and a Persian (Toman) shop: prices in RTL now read number-first ("۱۶٬۹۰۰٬۰۰۰ تومان"); currency symbols such as `$` no longer show as `&#36;` in the wallet block label, free-shipping bar and SMS; the SMS login no longer shows the code step before a code is sent; the mobile Cart block no longer overflows with long prices; "bought together" prices fit their column; the share "copy link" button works on plain http.

### 1.2.0
- Store tools panel (Rasta → Store tools): SMS panel + test SMS, login & OTP limits, after-login redirect, orders & delivery, order SMS per status, invoices, wallet/cashback/club, ticket intro + FAQ, AI review summaries (any OpenAI-compatible API), mobile-app config endpoint `GET /wp-json/rasta/v1/app-config`, plugin status with the recommended Elementor version.
- Theme settings panel covers every option from the settings screenshots (`explain-p3.txt`).
- Demos reworked: jewellery shop, SaaS/company landing, developer portfolio (original copy).
- New modules: AI tools, Mobile app API (both off by default).
- Header builder redesign: list with search, import, star for the default header and a ⋮ menu (set as default, duplicate, export, delete); editor with Desktop/Mobile tabs, Settings panel, "+" add-element dialog with search, chip toolbar (edit, duplicate, remove), drag and drop, JSON export/import.

### 1.1.0
- Plugin: 31 modules (new: wishlist, compare, quick view, swatches, labels, FBT, recently viewed, waitlist, free gifts, abandoned cart, mega menu, sliders, portfolio, popups, maintenance, custom code, performance, white label); layouts builder with display conditions and template parts; settings import/export; dashboard checklist and system status.
- Theme: header builder, page title & breadcrumbs, blog/shop/product/cart/footer/social Customizer sections, typography and custom font, portfolio templates.
- Fixes found by the new browser tests (`tools/browser-test.mjs`): infinite scroll stalled when the button stayed on screen; RTL phones opened the home page scrolled into empty space (hidden price text escaping the offers strip); non-Elementor HTML blocks (mega menu panels, pre-footer, `[rasta_block]`) printed the whole Elementor page instead of the block.

### 1.0.0
- First release: theme, Rasta Core plugin with 14 modules, three demos, English + Persian.

## License

GPL-2.0-or-later — see [`LICENSE`](LICENSE). Vazirmatn font: SIL OFL 1.1.
