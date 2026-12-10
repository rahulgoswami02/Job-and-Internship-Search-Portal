# Job and Internship Portal (Laravel MVC)

Laravel 12 MVC implementation of the existing job and internship portal. The original Django version remains in the parent folder.

## Features

- Student and employer registration, login, and role-based dashboards
- Student/employer profiles, skills, education, company details, and resume upload
- Job and internship listing creation, editing, and deletion
- Search by keyword, location, and opportunity type; pagination and related listings
- Applications with cover letters, duplicate prevention, status tracking, and notifications
- Saved jobs, hidden jobs, employer conversations, and read tracking
- Resume completion checker and print-to-PDF preview
- Company reviews, salary guide, and country/language preferences
- Portal administration for users, listings, applications, and reviews
- Repeatable demo listing seeder; sample applications are clearly identified as simulations

## Requirements

- PHP 8.2+
- Composer
- SQLite (or configure another Laravel-supported database in `.env`)

## Run on Windows

From this directory:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve
```

Open http://127.0.0.1:8000/. The default `.env.example` uses SQLite. Register a company account to post the first opportunity and a student account to apply.

For local UI testing, create 100,000 repeatable sample listings:

```powershell
php artisan portal:seed-demo-jobs --count=100000
```

The command only adds missing demo listings and never deletes employer-posted jobs. Applications to demo listings are stored as simulations and are not sent to real employers.

To grant portal administration to an existing account, register or create that account first, then run:

```powershell
php artisan portal:make-admin admin@example.com
```

Run the Laravel feature tests with:

```powershell
php artisan test
```

Configure production secrets, HTTPS, storage permissions, and a production database before deployment.
