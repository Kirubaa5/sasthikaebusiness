# Sasthika Database Architecture (Database Guide)

This guide details the Phase 2 database schema and relational architecture for Sasthika ebusiness.

## Relational Schema Overview
- **`users`**: Customer and administrative accounts with hashed passwords and `role` (`admin`, `editor`, `customer`).
- **`categories` & `products`**: Product taxonomy and core catalog items. Additive Phase 2 columns include `seed_variety`, `seed_quantity`, `sku`, `growing_season`, `germination_info`, `sowing_instructions`, `cultivation_details`, `is_featured`, and `is_seasonal`.
- **`product_variants`**: SKU-unique variants associated with products, supporting variant-level prices (`price_minor`) and active statuses.
- **`inventories`**: 1-to-1 inventory tracking per `product_variant_id` with unsigned integer quantities.
- **`product_images` & `product_attributes`**: Ordered gallery images and unique product attributes.
- **`blog_categories` & `blog_tags`**: Journal taxonomy with `post_tag` pivot table (`post_id`, `blog_tag_id`).
- **`posts`**: Journal articles with nullable foreign keys for `author_id` and `blog_category_id`, featured image paths, SEO metadata, and publication timestamps.
- **`homepage_banners`**: Promotional banners with ordering positions and active flags.
- **`business_settings`**: Unique key-value configuration store for public business parameters.
- **`contact_submissions`**: Visitor inquiries tracking name, email, message, and status.
- **`newsletter_subscriptions`**: Unique subscriber emails with subscription timestamps.

## Design Decisions & Conventions
- **Additive Migrations**: Phase 2 migrations are strictly additive to preserve existing storefront data and preview assets.
- **Pricing & Stock Authority**: Active variants (`is_active = true`) dictate authoritative pricing (`price_minor`) and inventory quantities. Legacy product pricing remains supported as a fallback when no active variants exist.
- **Sanitization on Read/Write**: Rich text fields across models and settings are processed through `RichTextSanitizer` to prevent XSS.
