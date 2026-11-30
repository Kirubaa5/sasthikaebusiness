# Sasthika Administration Guide (Admin Guide)

This guide documents the Phase 2 secure administrator and editor backend for Sasthika ebusiness.

## Authentication and Roles
- **Sign in**: Navigate to `/admin/login`. Authentication is rate-limited (5 attempts per minute per email/IP).
- **Interactive creation**: Run `php artisan admin:create` to interactively create an administrator or editor account securely.
- **Roles**:
  - `admin`: Full access to content management, homepage banners, business settings, contact submissions, and newsletter subscriptions.
  - `editor`: Access to product catalog, product variants, inventory, attributes, gallery images, journal posts, blog categories, and blog tags. Accessing business settings, contacts, or newsletter yields a 403 Forbidden response.
  - `customer`: Default role; strictly denied access to the admin backend.

## Managed Resources
Administrators and editors manage resources via `/admin/{resource}`:
1. **Products**: Complete product records including slug, category, SKU, legacy price in minor units (e.g. paise), seed variety, seed quantity, growing season, rich text descriptions (sanitized), and feature/seasonal flags.
2. **Product variants**: SKU-specific variants with weights, seed quantities, minor-unit prices (`price_minor`), and active status.
3. **Variant inventory**: 1-to-1 inventory quantities linked to variant IDs (`product_variant_id`), avoiding stock duplication.
4. **Product gallery images**: Ordered image positions (`position`) and alternative text (`alt`).
5. **Product attributes**: Custom key-value pairs unique per product.
6. **Journal posts**: Blog articles with authors, categories, tags, tags pivot (`post_tag`), featured images, SEO metadata, and scheduled publication timestamps (`published_at`).
7. **Blog categories & Tags**: Taxonomy for the journal.
8. **Homepage banners**: Active promotional banners.
9. **Business settings**: Whitelisted public settings (`name`, `phone`, `email`, `address`, `announcement`, `about`, `shipping_returns`, `privacy`, `terms`, `facebook_url`, `instagram_url`). Rich text and URLs are validated and sanitized.
10. **Contact submissions**: View contact messages, update status (`new`, `in_progress`, `resolved`), or delete spam.
11. **Newsletter subscriptions**: View subscriber emails and subscription timestamps, with unsubscribe/delete support.

## Security & Uploads
- **CSRF & Sessions**: All admin routes are protected by session authentication, CSRF verification, and rate limiting.
- **File Uploads**: Uploaded images (JPG, PNG, WebP up to 5 MB and 16 megapixels) are re-encoded via GD into WebP derivatives (max 2000px). Temporary HTTP originals are not retained. Public-relative paths (`storage/uploads/...`) are stored and served via `asset()`.
- **Rich Text Sanitization**: `RichTextSanitizer` enforces a strict allowlist (paragraphs, headings h2-h4, bold/emphasis, lists, blockquotes, and `<a>` with safe hrefs/nofollow) on write and read.
