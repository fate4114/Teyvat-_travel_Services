# Teyvat Travel Services

Teyvat Travel Services is a travel booking web application for tours across the seven nations of Teyvat. The public website introduces the destinations, while the Customer Portal handles reservations and the Director Console manages bookings, packages and passenger records.

## Features

### Customer Portal

- Account registration and login
- Package catalog with search filters and departure availability
- Itemized bookings with add-ons, group discounts and payment plans
- Invoice references, payment deadlines and departure countdowns
- Booking history and passenger record updates

### Director Console

- Separate Director login
- Dashboard for total bookings, pending and confirmed bookings, active packages and total revenue
- Search and filter bookings, and update booking and payment statuses
- Create, view, edit and delete tour packages and departure slots
- View, edit and delete passenger records

## Local setup

The application uses PHP 8+, MySQL or MariaDB, HTML, CSS and JavaScript. No PHP framework is required.

### 1. Set up Laragon

1. Install Laragon with PHP 8 or newer.
2. Clone or download the repository and place its project files directly in:

   `C:\laragon\www\teyvat`

3. Open Laragon and click **Start All** to start Apache and MySQL.
4. Use Apache for this setup because the project uses `.htaccess` files to restrict access to internal directories.

### 2. Import the database

**Warning:** `schema.sql` drops and recreates the `teyvat_travel` database. Back up any existing data before running it. Only reset the database when you intend to replace its contents.

Open Laragon's Terminal and run each command separately:

```bat
cd /d C:\laragon\www\teyvat
mysql -u root < database\schema.sql
mysql -u root < database\seed.sql
```

These commands assume the default local MySQL root account with an empty password. If your MySQL account uses a password, add the `-p` option and enter your password when prompted.

You can also use HeidiSQL from Laragon's **Database** button. Connect to your local database server, then run `database/schema.sql` followed by `database/seed.sql`.

### 3. Configure the database connection

The sample configuration is in `config/config.sample.php`. Its default settings are:

| Setting | Default value |
| --- | --- |
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `teyvat_travel` |
| Username | `root` |
| Password | Empty |
| Time zone | `Asia/Manila` |

The application uses the sample configuration if `config/config.php` does not exist. If your local database settings are different, create a local configuration file:

```bat
copy config\config.sample.php config\config.php
```

Edit `config/config.php` with your local database details. This file is excluded from Git. Keep real database credentials out of the repository.

### 4. Open the application

| Page | Laragon URL |
| --- | --- |
| Public website | [teyvat.test/index.html](http://teyvat.test/index.html) |
| Package catalog | [teyvat.test/catalog.php](http://teyvat.test/catalog.php) |
| Customer login | [teyvat.test/login.php](http://teyvat.test/login.php) |
| Director login | [teyvat.test/admin/login.php](http://teyvat.test/admin/login.php) |

If `teyvat.test` is unavailable, reload Laragon or use `http://localhost/teyvat/` followed by the same page path.

## Sample accounts

These accounts are provided by the seed script for local testing.

| Role | Email | Password |
| --- | --- | --- |
| Director | `director@teyvat.test` | `Director@123` |
| Customer | `customer@teyvat.test` | `Customer@123` |
| Customer | `aether@teyvat.test` | `Customer@123` |
| Customer | `hutao@teyvat.test` | `Customer@123` |

Use the Customer login page for customer accounts and the Director login page for the Director account. These demo credentials are for local evaluation only.

## Project structure

| File or directory | Purpose |
| --- | --- |
| `index.html` and nation pages | Public website and destination information |
| `login.php`, `register.php`, `logout.php` | Customer authentication |
| `catalog.php`, `package.php` | Package catalog and departure details |
| `book.php`, `booking.php`, `my-bookings.php` | Booking submission, invoices and booking history |
| `passengers-edit.php` | Customer passenger updates |
| `admin/` | Director dashboard and management pages |
| `includes/` | Database connection, sessions, pricing and shared PHP functions |
| `config/` | Database configuration |
| `database/schema.sql` | Database schema |
| `database/seed.sql` | Sample packages, departures, bookings and test accounts |
| `css/`, `js/` | Website and portal styling and scripts |

## Booking rules

- Standard packages cost PHP 15,000 per person or less. Expedition packages cost more than PHP 15,000.
- Groups of five or more travelers receive a 10% discount on the package fare.
- Add-ons are charged per traveler or per booking, depending on the add-on.
- Customers can choose full payment, a 20% down payment with the balance due 30 days before departure, or three to six monthly installments.
- New bookings require the first payment within 72 hours or by 23:59:59 on the day before departure, whichever comes first (Asia/Manila). Reminders subtract payments already recorded.
- The 20% option requires the balance date to fall after the first payment date. Only installment terms ending before departure appear at checkout. Short-notice trips may require full payment.
- Deleting a passenger record leaves the reserved seat count and invoice total unchanged.
- Departure availability is calculated from booked slots, excluding cancelled bookings.
- Customers can edit passenger records until three days before departure.
- Packages or departures with existing bookings must be retained to preserve booking and invoice records. They can be deactivated or closed instead.

## Security

The application is designed to use the following safeguards:

- PDO prepared statements and parameter binding for database queries.
- Server-side input validation and HTML output escaping.
- Separate Customer and Director access controls.
- Session-based authentication, password hashing and CSRF tokens.
- Apache `.htaccess` restrictions for the `includes/`, `config/` and `database/` directories.

Do not expose this local demo publicly with the sample accounts or default database credentials.

## Git workflow

- `main` holds the stable release.
- `dev` is used to integrate and test features.
- Feature branches are merged into `dev` through pull requests. After integration and testing, `dev` is merged into `main` for submission.

## General client inquiries

For an existing Tranche 4 installation, run only the additive migration from Laragon Terminal in the project root. Back up your local database first.

```bat
mysql -u root teyvat_travel < database\inquiries.sql
```

Fresh installations already include this table in the schema. Running the full schema again deletes existing data.

With JavaScript enabled, visitors can submit the homepage form without registering. A numbered receipt appears after the server confirms storage. Directors can open Inquiries to search, resolve or reopen a message. Staff contact travelers separately. This feature sends no automatic email. Do not use real personal data in class demonstrations.
