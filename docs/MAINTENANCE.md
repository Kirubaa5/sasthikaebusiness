# Routine Maintenance & Operations — Sasthika E-Business

This document outlines routine maintenance tasks, cache management, and monitoring procedures for the Sasthika E-Business application.

## 1. Cache Clearing & Optimization
After code deployments or configuration changes, run the following Artisan commands to optimize performance:
```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 2. Log Monitoring
- Application logs are stored in `storage/logs/laravel.log`.
- Monitor logs regularly for exceptions, failed payment callbacks, or rate-limit violations:
  ```bash
  tail -n 100 storage/logs/laravel.log
  ```

## 3. Database Maintenance
- Periodically check database table sizes and clean up expired guest session records or old audit logs if table growth becomes significant:
  ```sql
  OPTIMIZE TABLE payments, inventory_transactions, admin_activity_logs, sessions;
  ```

## 4. SSL Certificate Renewal
- Let's Encrypt SSL certificates managed through Hostinger auto-renew automatically. Verify renewal status quarterly in Hostinger hPanel.
