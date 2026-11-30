# Sasthika ebusiness — Seed-Selling E-Commerce Storefront (Phase 4 & Production Ready)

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

## Implemented Phase 4 E-Commerce & Production Features

- **Order Management Engine**: Immutable item snapshot preservation (product name, variant, quantity, unit price, discounts, taxes), unique order numbers (`SAS-XXXXXXXX`), database transactions with row-level locking (`lockForUpdate()`) for concurrency safety, and a validated 7-stage order lifecycle separating payment status from fulfillment status.
- **Payment Gateway Integration (Razorpay & COD)**: Server-side Razorpay order creation, HMAC SHA-256 signature verification, webhook signature validation with duplicate event protection (`payment_events`), failed payment recovery, refunds, and Cash on Delivery (COD). Never trusts client-side callbacks blindly.
- **Inventory Management Engine**: SKU-based stock tracking, atomic stock deductions, automatic restoration on cancellations/refunds, low-stock detection, and inventory adjustment history (`inventory_transactions`).
- **Professional Admin Dashboard**: Real-time business metrics (Revenue, Orders, Customers, Products Sold, Pending Orders, Low-Stock Alerts) and full administrative modules for Products, Categories, Variant Inventory, Orders, Customers, Payments, Shipments, Refunds, Coupons, Blog Posts, Banners, Shipping Zones, Business Settings, and Role-Based Access Control (Admin vs Editor RBAC).
- **Customer Order Experience & Invoices**: Status timelines, shipment tracking details, printable invoices/receipts, cancellation requests, and customer support contact options.
- **Production Hardening & Hostinger Deployment**: Automated optimization commands (`optimize`, `config:cache`, `route:cache`, `view:cache`), security headers, robots protection, CSRF configuration, and robust error handling.

---

## Testing & Quality Assurance

- **PHPUnit Feature Test Suite**: 75 tests, 357 assertions passing successfully (`tests/Feature/PhaseFourTest.php`, `PhaseThreeTest.php`, `AdminFeatureTest.php`, `BlogTest.php`, `StorefrontTest.php`) covering purchasing workflows, concurrent inventory locking, duplicate payment idempotency, Razorpay signature verification, cancellations, refunds, and unauthorized admin access protection.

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
