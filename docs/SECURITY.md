# Security Architecture & Hardening — Sasthika E-Business

This document outlines the security architecture, threat mitigations, and compliance measures implemented across Sasthika E-Business.

## 1. Authentication & Authorization (RBAC)
- **Google OAuth 2.0**: Customer accounts authenticate exclusively via secure Google OAuth with cryptographically generated state parameter verification (`hash_equals`) to prevent CSRF login attacks.
- **Admin Authentication**: Separate admin authentication portal (`/admin/login`) with robust rate limiting (`throttle:10,1`).
- **Role-Based Access Control (RBAC)**: Enforced via Laravel Gates (`manage-content`) restricting administrative resource management, inventory modifications, and order status updates to verified administrative personnel.

## 2. Session Security & Cookies
- **Session Encryption**: All session data is encrypted at rest and in transit.
- **Secure Cookies**: `SESSION_SECURE_COOKIE=true` enforced in production environments, ensuring cookies are transmitted strictly over HTTPS.
- **SameSite Policy**: HttpOnly and SameSite cookie attributes configured to prevent cross-site script theft and CSRF token interception.

## 3. Cross-Site Request Forgery (CSRF) Protection
- Laravel's native CSRF token middleware protects all state-changing POST, PUT, PATCH, and DELETE routes.
- Webhook endpoints (e.g., `/webhook/razorpay`) are explicitly exempted from CSRF but verified via cryptographic HMAC signatures (`X-Razorpay-Signature`).

## 4. Security Headers Middleware (`StorefrontHeaders`)
Every HTTP response issued by the application includes industry-standard security headers:
- `X-Content-Type-Options: nosniff` (prevents MIME-sniffing attacks).
- `X-Frame-Options: SAMEORIGIN` (prevents clickjacking attacks).
- `Referrer-Policy: strict-origin-when-cross-origin` (controls referrer information leakage).
- `Permissions-Policy: camera=(), microphone=(), geolocation=()` (disables unused sensitive browser APIs).

## 5. Input Validation & Sanitization
- **Strict Validation Requests**: Form requests (`ShopRequest`, `BlogRequest`, `AdminResourceRequest`) enforce strict type, length, regex (e.g., Indian PIN code matching `/^\d{6}$/`), and existence rules.
- **Rich Text Sanitization**: `RichTextSanitizer` cleans HTML input using DOM Purifier / HTML Purifier principles to prevent Stored Cross-Site Scripting (XSS) on blog posts and product descriptions.

## 6. Financial & Inventory Integrity
- **Server-Side Payment Verification**: Razorpay frontend checkout callbacks never trust client-supplied data blindly; cryptographic HMAC-SHA256 signatures (`razorpay_order_id | razorpay_payment_id`) are rigorously verified on the server before capturing payments.
- **Idempotent Webhooks**: Duplicate webhook deliveries are detected and safely ignored via event ID logging and payment status checks.
- **Concurrency Locking**: Inventory stock deductions use database row-level locks (`lockForUpdate()`) to prevent race conditions and overselling.

## 7. Environment & Credential Protection
- `.env` files and configuration secrets are excluded from public source control.
- Debug mode (`APP_DEBUG=false`) must be strictly enforced in production to prevent stack trace information disclosure.
