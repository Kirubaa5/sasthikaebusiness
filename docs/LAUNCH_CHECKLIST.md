# Pre-Launch Operational & Credential Checklist — Sasthika E-Business

Use this checklist prior to launching Sasthika E-Business on the live production domain.

## [ ] 1. Domain & DNS
- [ ] Domain pointed to Hostinger nameservers.
- [ ] A and CNAME records verified and propagated.

## [ ] 2. SSL & Security
- [ ] Let's Encrypt SSL active (`https://` enforced).
- [ ] `APP_ENV=production` and `APP_DEBUG=false` set in `.env`.
- [ ] `APP_KEY` generated (`php artisan key:generate`).
- [ ] `SESSION_SECURE_COOKIE=true` enabled.

## [ ] 3. Payment Gateway (Razorpay Live)
- [ ] Razorpay account verified and switched to **Live Mode**.
- [ ] `SERVICES_RAZORPAY_KEY` and `SERVICES_RAZORPAY_SECRET` updated in `.env`.
- [ ] Webhook endpoint configured in Razorpay Dashboard (`https://yourdomain.com/webhook/razorpay`).
- [ ] Test live transaction performed and verified.

## [ ] 4. Google OAuth 2.0 (Production)
- [ ] Google Cloud Console OAuth consent screen configured.
- [ ] Authorized redirect URI set to `https://yourdomain.com/auth/google/callback`.
- [ ] `SERVICES_GOOGLE_CLIENT_ID` and `SERVICES_GOOGLE_CLIENT_SECRET` updated in `.env`.

## [ ] 5. Database & Seeders
- [ ] Production database created on Hostinger MySQL.
- [ ] Migrations executed (`php artisan migrate --force`).
- [ ] Initial administrative user and catalog categories seeded.

## [ ] 6. Search Engine Optimization & Verification
- [ ] `public/robots.txt` verified.
- [ ] XML sitemap accessible at `https://yourdomain.com/sitemap.xml`.
- [ ] Google Search Console property verified and sitemap submitted.

## [ ] 7. Cron Jobs & Backups
- [ ] Laravel scheduler cron job configured in Hostinger hPanel.
- [ ] Automated daily backups verified in Hostinger hPanel.
