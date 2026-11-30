# Sasthika ebusiness — Seed-Selling E-Commerce Storefront (Phase 3)

A premium, fully dynamic seed-selling e-commerce website built for **Sasthika ebusiness**, designed for production deployment on Hostinger Web or Cloud Hosting.

## Technology Stack

- **Backend**: PHP 8.3+, Laravel 12
- **Database**: MySQL / SQLite (with preview catalog fallback mode when DB is unconfigured)
- **Frontend**: Laravel Blade, Tailwind CSS v4, Vanilla JavaScript, Alpine.js v3
- **Asset Compilation**: Vite
- **Icons**: Lucide Icons

---

## Project Structure & Architecture (`docs/ARCHITECTURE.md`)

- **Modular Separation**: Clear separation between Models (`Product`, `Category`, `Post`, `ShoppingCart`, `Order`, `Coupon`, `ShippingZone`), Services (`CatalogService`, `CartService`, `CheckoutService`), Form Requests, Middleware (`StorefrontHeaders`), and Controllers (`CatalogController`, `BlogController`, `PageController`, `AccountController`, `CartController`, `CheckoutController`, `GoogleController`).
- **Catalog Source Isolation**: `CatalogService` inspects `CATALOG_SOURCE` (`preview` vs `database`). In preview mode, it serves verified asset-derived products without silent database fallbacks.
- **Security & Headers**: Custom middleware injects `X-Robots-Tag: noindex,nofollow` during preview mode and applies security headers across all responses.

---

## Implemented Phase 3 E-Commerce Features

- **Google OAuth Customer Authentication**: Secure OAuth flow with state parameter validation, verified email checks, stable Google ID storage, secure session regeneration, and logout.
- **Customer Account & Saved Addresses**: Comprehensive customer profile management, saved Indian delivery addresses CRUD with default address selection, and order history & detail views with strict ownership protection (customers can never access other customers' data).
- **Shopping Cart & Database Persistence**: Guest session carts and authenticated database carts, variant selection against active product variants and live inventory, quantity limits & out-of-stock validation, guest cart merging upon login, and server-side authoritative pricing (never trusting browser price payloads).
- **Secure Checkout & Shipping Calculation**: Indian PIN code validation (exact 6 digits), shipping rate calculation in INR based on delivery state and shipping zones, coupon application (percentage and fixed discounts with minimum order thresholds), and transactional order placement with online test payment or Cash on Delivery (COD) and terms acceptance.

---

## Testing & Quality Assurance

- **PHPUnit Feature Test Suite**: 71 tests, 344 assertions passing successfully (`tests/Feature/PhaseThreeTest.php`, `AdminFeatureTest.php`, `BlogTest.php`, `StorefrontTest.php`) covering guest browsing, Google OAuth callback validation, cart persistence, cart sync on login, out-of-stock validation, server-side authoritative pricing, unauthorized account access protection, and PIN code / shipping calculations.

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

5. **Run Tests**:
   ```powershell
   php artisan test
   ```
