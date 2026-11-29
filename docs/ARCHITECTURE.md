# Architecture - Sasthika ebusiness

## Architectural Principles

1. **Modular Laravel Structure**: Separation of concerns across Models, Services, Form Requests, Middleware, Controllers, and Blade Views.
2. **Explicit Catalog Sourcing**: `CatalogService` enforces explicit boundary between preview mode (`CATALOG_SOURCE=preview`) and database mode (`CATALOG_SOURCE=database`). No silent fallback on database errors.
3. **Strict Validation**: Request parameters (`q`, `category`, `sort`) are validated via `ShopRequest` FormRequest with strict whitelist checks against category slugs and allowed sorting criteria.
4. **Resilient Error Handling**: Custom 404 and 500 error views ensure clean visitor experiences without exposing stack traces.

---

## Directory Structure

```
D:\business website\
├── app\
│   ├── Http\
│   │   ├── Controllers\    # CatalogController, BlogController, PageController
│   │   ├── Middleware\     # StorefrontHeaders
│   │   └── Requests\       # ShopRequest
│   ├── Models\             # Category, Product, Post
│   └── Services\           # CatalogService
├── bootstrap\              # app.php, providers.php
├── config\                 # app, storefront, database, session, view, etc.
├── database\               # migrations (categories, products, posts), seeders
├── public\                 # entry index.php, htaccess, media/ (WebP derivatives)
├── resources\
│   ├── css\                # app.css (Tailwind v4 theme)
│   ├── js\                 # app.js (Alpine.js v3, Lucide icons)
│   └── views\              # Blade layouts, components, home, shop, products, blogs, pages, errors
├── routes\                 # web.php, console.php
├── tests\                  # Feature\StorefrontTest.php, TestCase.php
├── tools\                  # server.php, prepare-assets.mjs, browser-check.mjs, inspect-videos.mjs
└── docs\                   # ASSET_INVENTORY.md, ARCHITECTURE.md, DESIGN_SYSTEM.md, PROJECT_PROGRESS.md
```
