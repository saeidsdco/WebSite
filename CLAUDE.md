# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Static, multi-page Persian corporate site for **بردیا سیستم** (Bardia System), maker of the Sigma Plus accounting software. Address: www.BardiaSys.ir. Plain HTML/CSS/vanilla JS — no framework, bundler, package manager, lint, or tests. Open an `.html` file in a browser to preview; there is no build or dev server.

`Claude.cmd` in the root is **not** a script — it is the original project brief in plain Persian text (site goals, IranSans license location, and the MyResource constraint).

## Structure

- `index.html`, `products.html`, `tools.html`, `howtobuy.html`, `faq.html`, `contact.html` — all six pages, each with the full shared chrome: skip-link, `.site-header` > `.main-nav` + `.header-cta`, `<main id="main">`, `.site-footer`. There are no templates or partials; **the header/nav/footer markup is duplicated in every file and must be kept in sync by hand.** Nav order is fixed: index, products, tools, howtobuy, faq, contact, then nav-cta → `howtobuy.html`. The current page carries `aria-current="page"`.
- `css/site.css` (~880 lines) — the single design system. Line 1 is `@import url(fontiran.css);`, then `:root` tokens (colors `--ink-900`…`--text-2`, `--primary`, `--accent`, `--radius-*`, `--shadow-*`, `--container: 1180px`, `--header-h`, `--ease`). Components are grouped under Persian comment headers (هدر، هیرو، بخش‌ها، فوتر، ریسپانسیو); breakpoints at max-width 1100px / 960px / 640px, plus a `prefers-reduced-motion` block.
- `css/fontiran.css` — vendor file loading the licensed IRANSansX webfont from `css/fonts/woff|woff2` (weights 100–1000). Keep its license header intact. `css/style.css` and the three `css/*.html` demo pages are Fontiran's vendor samples, not used by the site — do not wire them into a page.
- `js/main.js` (~60 lines) — mobile nav (aria-expanded swap, Escape closes and restores focus, auto-close above 1100px, body scroll lock), `.site-header.scrolled` past 8px of scroll, and IntersectionObserver that adds `.in` to `.reveal` elements (with fallback when IO is missing).
- `MyResource/` — the user's own resource area (font vendor packages). **Never read, edit, or reference it.**
- `images/` — currently just `logo.png`.

## Conventions

- Every page sets `<html lang="fa-IR" dir="rtl">`, a meta description, `theme-color` `#092e3a`, the favicon, a preload for `css/fonts/woff2/IRANSansX-Regular.woff2`, and an inline `<script>` that adds the `js` class to `<html>` — that script must stay before any CSS that keys off `.js`.
- All styling goes through the `:root` tokens in `css/site.css`; add new rules to that file under its Persian comment sections rather than creating new stylesheets or inline styles.
- Persian copy with Persian digits; wrap phone numbers, emails, and Latin text in `.ltr` spans so they render left-to-right.
- Icons are inline SVG (`viewBox="0 0 24 24"`, `aria-hidden="true"`) — no icon font or library.
- Existing accessibility patterns to preserve: skip-link, `aria-label` / `aria-expanded` / `aria-current`, `role="img"` product mockups, and reduced-motion support.
- The contact form is intentionally a non-functional mock (`onsubmit="return false;"`) until a backend exists.
