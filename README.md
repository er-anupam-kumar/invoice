# BusinessSuite Billing SaaS

BusinessSuite is a Laravel 12 multi-tenant billing and business-management application for Indian businesses.

## Development setup

Requirements:

- PHP 8.3 or newer
- Composer 2
- MySQL 8
- Apache or PHP's local development server

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Configure MySQL in `.env` before migrating.

Demo credentials:

- Super Admin: `admin@example.com` / `Admin@123456`
- Vendor owner: `owner@example.com` / `Owner@123456`
- Staff accountant: `staff@example.com` / `Staff@123456`

## Implemented foundation

- Vendor, business, user, staff, role, and permission foundations
- Strict business-level access middleware and scoped tenant context
- GST intra-state and inter-state calculation service
- Database-locked invoice sequence allocation
- Transactional invoice and stock updates
- DomPDF invoice output
- Audit logging
- Subscription-ready database structures

## Apache

Set the Apache virtual host document root to `public/` and enable `mod_rewrite`. Keep the rest of the application outside the document root.

```apache
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/inv/public"
    <Directory "C:/xampp/htdocs/inv/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

For Ubuntu or cPanel, upload the project outside `public_html` where possible, point the web root to `public/`, and enable Apache rewrite rules.

Set writable permissions for `storage/` and `bootstrap/cache/`. Use UTC in the database and `Asia/Kolkata` for display configuration.

## Production optimization

```sh
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
