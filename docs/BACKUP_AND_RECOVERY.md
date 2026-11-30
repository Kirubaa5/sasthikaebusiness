# Database Backup & Recovery Procedures — Sasthika E-Business

This document outlines the backup, retention, and disaster recovery procedures for the Sasthika E-Business MySQL database.

## 1. Automated Backups via Hostinger
- **Frequency**: Daily automated backups configured via Hostinger hPanel (**Files > Backup**).
- **Retention**: Last 7 daily backups and 2 weekly backups retained by Hostinger infrastructure.

## 2. Manual Database Backups (Artisan / CLI)
When performing major updates or manual migrations, generate an SQL dump:
```bash
mysqldump -u u123456789_dbuser -p u123456789_sasthika > backup_$(date +%Y%m%d_%H%M%S).sql
```
Compress the backup:
```bash
gzip backup_*.sql
```

## 3. Database Restoration Procedure
In the event of database corruption or data loss:
1. Access Hostinger hPanel > **MySQL Databases** or access MySQL via SSH.
2. Drop existing tables or create a clean database.
3. Import the backup SQL file:
   ```bash
   mysql -u u123456789_dbuser -p u123456789_sasthika < backup_YYYYMMDD_HHMMSS.sql
   ```
4. Clear application cache:
   ```bash
   php artisan cache:clear
   php artisan config:clear
   ```

## 4. Disaster Recovery Checklist
1. Verify latest backup integrity.
2. Put application into maintenance mode if necessary (`php artisan down`).
3. Restore database schema and transactional data.
4. Verify application connectivity and test checkout flow.
5. Bring application back online (`php artisan up`).
