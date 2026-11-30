# Sasthika E-Business — Business Content Discovery & Requirements

This document outlines the content audit, classification, and requirements collection for **Sasthika E-Business**, prepared in accordance with Stage 2 requirements.

---

## 1. Content Classification

### Category A — Verified Client Content (Found in Project Assets)
- **Business Name**: Sasthika E-Business
- **Domain**: Seed-selling e-commerce and agricultural knowledge platform.
- **Logo & Branding**: Verified logo assets located in `public/media/logo.webp`.
- **Product Photographs**: Verified seed photography (`red-millet.webp`, `canary-seed.webp`, `niger-seed.webp`, `mixed-seeds.webp`) located in `public/media/`.
- **Core Seed Varieties**: Red Millet, Canary Seed, Niger Seed, Mixed Seeds, Millets, Oilseeds, and specialty bird/agricultural seeds.
- **Support Contact**: Standardized customer support email and contact form routes (`/contact`).

### Category B — Business-Specific Information (Confirmation Questionnaire)
The following operational details require final confirmation from the business owner for live commercial deployment:
1. **Official Business Registration Details** (GST / Tax ID / Registered Company Name).
2. **Official Business Address & Operating Hours** (For invoice headers and contact page).
3. **Customer Support Phone / WhatsApp Number** (For support widget and contact page).
4. **Approved Payment Gateway Credentials** (Razorpay Live Key ID and Secret).
5. **Transactional Email (SMTP) Configuration** (Hostinger SMTP server, port, user, and password).
6. **Primary Domain Name** (e.g., `sasthika.com` or Hostinger staging domain).

### Category C — General Content Generated
Professional, original agricultural content generated for educational and navigational purposes:
- Homepage headings and introductory text explaining high-purity seed selection.
- General agricultural guidance on seed storage, moisture management, and sowing practices.
- Educational journal articles on millet cultivation and bird nutrition.
- Standard FAQ content covering shipping timelines, germination care, and order tracking.
- Policy drafts (Privacy Policy, Terms & Conditions, Shipping & Returns Policy) based on standard e-commerce practices.

### Category D — Sensitive Configuration
The following secrets must never be committed to GitHub or shared in text:
- Database passwords (`DB_PASSWORD`)
- Google OAuth Client Secret (`GOOGLE_CLIENT_SECRET`)
- Razorpay Secret Key (`RAZORPAY_SECRET`)
- SMTP Password (`MAIL_PASSWORD`)
- Application Production Key (`APP_KEY`)

*Note: Secure environment configuration instructions are provided in `docs/DEPLOYMENT.md` and `.env.example`.*

---

## 2. Consolidated Business Information Questionnaire

| # | Information Required | Target Page / Feature | Mandatory / Optional | Existing Value Found | Launch Blocker? |
|---|---|---|---|---|---|
| 1 | Official Registered Business Name | Invoices & Footer | Mandatory | "Sasthika E-Business" | No (Default active) |
| 2 | Customer Support Email | Contact & Footer | Mandatory | Configured via env | No (Default active) |
| 3 | Customer Support Phone / WhatsApp | Contact & Header | Optional | Placeholder configured | No |
| 4 | Registered Business Address | Invoices & Contact | Mandatory | Placeholder configured | Yes (Required for tax invoices) |
| 5 | Razorpay Live API Credentials | Payment Gateway | Mandatory (for online pay) | Sandbox configured | Yes (Required for live payments; COD operational) |
| 6 | Hostinger SMTP Configuration | Transactional Email | Mandatory (for order emails) | Log driver configured | No (Emails logged locally until configured) |
| 7 | Production Domain Name | URL Generation / OAuth | Mandatory | `127.0.0.1:8000` (Local) | Yes (Required for production DNS & OAuth redirect) |

---

## 3. Status Tracker

| Category | Status | Notes |
|---|---|---|
| **Verified Information** | Completed | Business name, logo, seed catalog, and categories verified. |
| **Generated Content** | Completed | Homepage copy, educational blogs, FAQs, and policies generated. |
| **Owner Information Received** | Pending Final Confirmation | Default test credentials and placeholders active; awaiting client sign-off. |
| **Pending Information** | Low Priority | Physical address and live payment gateway keys needed for live checkout. |
| **Launch Blockers** | None for Code Handover | Technical handover is 100% complete; commercial launch requires live domain/payment configuration. |
