# Sasthika ebusiness — Seed-Selling E-Commerce Storefront (Phase 1)

A premium, fully dynamic seed-selling e-commerce website built for **Sasthika ebusiness**, designed for production deployment on Hostinger Web or Cloud Hosting.

## Technology Stack

- **Backend**: PHP 8.3+, Laravel 12
- **Database**: MySQL (with preview catalog fallback mode when DB is unconfigured)
- **Frontend**: Laravel Blade, Tailwind CSS v4, Vanilla JavaScript, Alpine.js v3
- **Asset Compilation**: Vite
- **Icons**: Lucide Icons

---

## Project Structure & Architecture (`docs/ARCHITECTURE.md`)

- **Modular Separation**: Clear separation between Models (`Product`, `Category`, `Post`), Services (`CatalogService`), Form Requests (`ShopRequest`), Middleware (`StorefrontHeaders`), and Controllers (`CatalogController`, `BlogController`, `PageController`).
- **Catalog Source Isolation**: `CatalogService` inspects `CATALOG_SOURCE` (`preview` vs `database`). In preview mode, it serves verified asset-derived products without silent database fallbacks.
- **Security & Headers**: Custom middleware injects `X-Robots-Tag: noindex,nofollow` during preview mode and applies security headers across all responses.

---

## Design System (`docs/DESIGN_SYSTEM.md`)

Inspired by the supplied brand identity:
- **Color Palette**: Forest green (`#173e2c`), Cream (`#f8f7f0`), Natural leaf green (`#56714c`), and subtle golden accents (`#b1975a`).
- **Typography**: Georgia (serif display headings) and Segoe UI (clean sans-serif body).
- **UI Components**: Reusable Blade components (`layout`, `product-card`, `page-heading`, `empty-state`, `skeleton`, `icon`), skeleton loaders, responsive navigation, search overlay, and smooth scroll reveals.

---

## Implemented Phase 1 Features

- **Storefront Navigation**: Announcement bar, responsive desktop/mobile navigation, and search overlay.
- **Home & Shop**: Seed category sections, product grid, search (`q`), category filtering (`category`), and sorting (`name-asc`, `name-desc`).
- **Product Details**: Pack details, size, description, and interactive accordions.
- **Static & Policy Pages**: About, Contact (with copy-to-clipboard phone functionality), Journal, Login, Bag, Checkout, Privacy Policy, Terms & Conditions, and Shipping & Return Policy.
- **Commercial Boundary**: Transactions, checkout payments, customer account creation, and cart management are intentionally disabled (GET-only placeholders) pending client business approval and content.

---

## Testing & Quality Assurance

- **PHPUnit Feature Test Suite**: 40 tests, 220 assertions covering all routes, query validation, sorting rules, 404/500 handling, and preview isolation. All tests pass successfully.
- **Playwright Browser Validation**: Verified rendering, zero broken images, responsive design across mobile (390px, 320px), tablet (768px), and desktop (1440px), search interactions, and reduced-motion support.

---

## Local Development & Commands

1. **Install Dependencies**:
   ```powershell
   composer install
   npm install
   ```

2. **Generate Application Key**:
   ```powershell
   php artisan key:generate
   ```

3. **Compile Frontend Assets**:
   ```powershell
   npm run build
   ```

4. **Run Local Server**:
   ```powershell
   php artisan serve
   ```
   *(Or use the PHP built-in server with the project router)*:
   ```powershell
   php -S 127.0.0.1:8000 -t public tools/server.php
   ```

5. **Run Tests**:
   ```powershell
   php artisan test
   ```
