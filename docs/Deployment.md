## Deployment and Configuration

### Requirements
- PHP 8.1+
- MySQL 8.x (utf8mb4)
- Apache or Nginx with PHP-FPM
- `mbstring`, `pdo_mysql`, `gd` extensions

### Environment
- `DB_DSN` (e.g., `mysql:host=localhost;dbname=essential_crm;charset=utf8mb4`)
- `DB_USER`, `DB_PASS`
- `APP_URL` (e.g., `https://crm.example.com`)
- `UPLOAD_DIR` (writable)
- `MAILER_DSN` (SMTP)

### Setup
1. Create database and user, grant privileges
2. Import schema DDL
3. Configure vhost and PHP-FPM
4. Set file permissions for `UPLOAD_DIR`
5. Configure SMTP

### CSV Import/Export
- Import: POST `/api/leads/import` with CSV (headers: `venue_name,venue_type,city,email,phone,stage,score`)
- Export: GET `/api/leads/export?stage=meeting&venue_type=mall`

### Backup & Restore
- Daily `mysqldump` + code zip
- Test restore quarterly

### Caching & Sessions
- PHP sessions stored server-side; consider Redis for scale
- Cache public list pages with short TTL

