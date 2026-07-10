# Dodong Frankie Carwash Inventory Management System

A web-based inventory management system for a carwash business. The system helps monitor product stock, stock-in records, service usage, low-stock alerts, forecasting, reports, audit logs, staff account approval, and password-change requests.

## Features

- Inventory product management
- Category and supplier management
- Stock in, stock adjustment, and inventory history
- Service management and service-product assignment
- Service usage logging with admin approval workflow
- Low-stock alerts and reorder list
- Inventory forecasting
- Reports and audit logs
- Staff registration with pending admin approval
- User password-change request workflow
- Role-based access for admin/staff users

## Tech Stack

- PHP
- MySQL/MariaDB
- HTML, CSS, JavaScript
- Font Awesome
- Chart.js
- XAMPP local server

## Requirements

- XAMPP with Apache and MySQL enabled
- PHP 8 or compatible PHP version
- MySQL/MariaDB
- Web browser

## Local Setup

1. Copy this project folder into your XAMPP `htdocs` directory.

2. Start Apache and MySQL from the XAMPP Control Panel.

3. Create the database in phpMyAdmin or MySQL:

```sql
CREATE DATABASE carwash_inventory;
```

4. Import the database schema:

```text
database/carwash_inventory_schema.sql
```

5. Optional: import the sample local admin account:

```text
database/seed_admin_example.sql
```

6. Check the database connection in `config.php`:

```php
$conn = new mysqli("localhost", "root", "", "carwash_inventory");
```

7. Open the system in your browser:

```text
http://localhost/carwash_inventory/login.php
```

## Sample Local Admin

If you imported `database/seed_admin_example.sql`, you can log in locally with:

```text
Username: admin
Password: ChangeMe123!
```

Change this password immediately after setup. Do not use the sample account for production deployment.

## Important Notes

- This repository is prepared for source-code sharing only.
- GitHub Pages cannot run this system because it requires PHP and MySQL.
- The database export included here is schema-only, so real user accounts, logs, and inventory records are not uploaded.
- Backup files, document drafts, and the `ui_ux_preview` comparison copy are intentionally excluded from GitHub.

## Project Context

This system was developed as a Software Engineering 1 school project for a web-based carwash inventory management workflow.
