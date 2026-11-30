# Deployment Guide — Sasthika E-Business (Hostinger Production)

This guide details the procedures for deploying Sasthika E-Business to Hostinger Web & Cloud hosting environments.

## 1. Hosting Environment Requirements
- **Hosting Type**: Hostinger Business Web Hosting or Cloud Startup (or higher).
- **PHP Version**: PHP 8.3 (or 8.2 minimum) with required extensions:
  - `OpenSSL`, `PDO`, `Mbstring`, `Tokenizer`, `XML`, `Ctype`, `JSON`, `BCMath`, `GD`, `PDO_SQLite` (for test suite).
- **Document Root**: Must point explicitly to the Laravel public directory:
  - `domains/yourdomain.com/public_html/public`
- **Database**: MySQL 8.0+ or MariaDB 10.5+ with InnoDB storage engine.
- **Node.js**: Node.js 18+ & NPM (required only for building frontend assets via Vite prior to deployment upload).

## 2. Pre-Deployment Build (Local or CI)
Before uploading files to Hostinger file manager or via Git deployment:
1. Install PHP dependencies:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
2. Build frontend assets:
   ```bash
   npm install && npm run build
   ```
   This generates compiled assets inside `public/build/`.

## 3. Hostinger File Setup & Document Root Configuration
1. Log in to **Hostinger hPanel**.
2. Navigate to **Website > Advanced > File Manager** or use Git deployment.
3. Upload project files to your domain root (`domains/yourdomain.com/public_html/` or similar). Ensure `public/` contents (or the entire project with document root pointing to `public/`) are correctly configured so `index.php` is served directly.
4. Verify that `public/.htaccess` is present:
   ```apache
   <IfModule mod_rewrite.c>
       <IfModule mod_negotiation.c>
           Options -MultiViews -Indexes
       </IfModule>

       RewriteEngine On

       # Handle Authorization Header
       RewriteCond %{HTTP:Authorization} .
       RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

       # Redirect Trailing Slashes If Not A Folder...
       RewriteCond %{REQUEST_FILENAME} !-d
       RewriteCond %{REQUEST_RULE} (.*)/$
       RewriteRule ^(.*)/$ /$1 [R=301,L]

       # Handle Front Controller...
       RewriteCond %{REQUEST_FILENAME} !-d
       RewriteCond %{REQUEST_FILENAME} !-f
       RewriteRule ^ index.php [L]
   </IfModule>
   ```

## 4. Environment Configuration (`.env`)
Create or update `.env` in the root directory (one level above `public/`) with production values:
```env
APP_NAME="Sasthika E-Business"
APP_ENV=production
APP_KEY=base64:YOUR_GENERATED_32_CHAR_KEY
APP_DEBUG=false
APP_URL=https://yourdomain.com

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u123456789_sasthika
DB_USERNAME=u123456789_dbuser
DB_PASSWORD='YourSecureDatabasePassword'

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

SERVICES_GOOGLE_CLIENT_ID=your-google-client-id.apps.googleusercontent.com
SERVICES_GOOGLE_CLIENT_SECRET=your-google-client-secret
SERVICES_GOOGLE_REDIRECT=https://yourdomain.com/auth/google/callback

SERVICES_RAZORPAY_KEY=rzp_live_your_key_id
SERVICES_RAZORPAY_SECRET=your_live_razorpay_secret
```

## 5. Database Setup & Migrations
1. In Hostinger hPanel, create a MySQL database and user.
2. Run migrations via SSH terminal or Laravel Artisan command (if SSH is enabled):
   ```bash
   php artisan migrate --force
   ```
   *(Optional)* Seed initial database records if required:
   ```bash
   php artisan db:seed --force
   ```

## 6. Permissions & Storage Caches
Ensure storage and bootstrap cache directories are writable by the web server (chmod 755 or 775):
```bash
chmod -R 775 storage bootstrap/cache
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 7. Cron Jobs (Scheduled Tasks)
In Hostinger hPanel under **Advanced > Cron Jobs**, set up a cron job to run every minute:
- **Command**: `/usr/bin/php /home/u123456789/domains/yourdomain.com/public_html/artisan schedule:run >> /dev/null 2>&1`

## 8. SSL & Webhook Configuration
1. Install a free **Let's Encrypt SSL certificate** in Hostinger hPanel under **SSL**.
2. Configure **Razorpay Webhook URL** in your Razorpay Dashboard:
   - URL: `https://yourdomain.com/webhook/razorpay`
   - Events: `payment.captured`, `order.paid`, `payment.failed`
3. Configure **Google OAuth Authorized Redirect URI** in Google Cloud Console:
   - URI: `https://yourdomain.com/auth/google/callback`
