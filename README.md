# Hiroba — Student Services & Micro-Freelancing Marketplace

**Hiroba** is a campus-focused student services and micro-freelancing marketplace built with **Vanilla PHP 8.2**, **MySQL (PDO)**, **Bootstrap 5.3**, and **Chart.js**. It connects university students who want to hire peer talent with accredited student freelancers under transparent fixed pricing, structured order workflows, and administrative moderation.

---

## Features

### Marketplace & Discovery
- **Plaza Feed (`public/index.php`)**: Browse active student services with live AJAX (`fetch`) keyword search, horizontally scrollable category filter pills, pagination without full page reloads, and Light/Dark theme persistence.
- **Service Detail & Fixed-Price Checkout (`public/service.php`)**: View full service scope, buyer requirements, seller profile, completed order stats, and place orders with mandatory project briefs.

### Role-Based User Workflows
- **Student Buyers (`public/dashboard.php`, `public/order.php`)**: Track purchases with real-time AJAX order status syncing, review submitted cloud deliverable links, approve and complete orders, request revisions with visible revision notes, cancel eligible orders, and report policy violations (`public/report.php`).
- **Accredited Student Sellers (`public/settings.php`, `public/service-new.php`, `public/service-edit.php`, `public/service-hide.php`)**: Apply for seller accreditation with Student ID verification, upload profile avatars and service cover images, create/edit/hide listings, accept or decline orders, and submit versioned deliverable links.
- **Hiroba Administrators (`public/admin.php`)**:
  - **Seller Vetting**: Approve, reject (with feedback), or suspend student seller applications and inspect ID documents.
  - **Users Directory**: View, search, and filter all registered accounts (`admin_users_list` SQL view).
  - **Community Reports**: Adjudicate student reports (hide violating listings or dismiss).
  - **Categories Management**: Add, edit, hide/show, or safely delete service categories.
  - **Account Recovery & Unlock**: Lift brute-force login lockouts and issue direct administrator password resets.
  - **Analytics & Metrics**: Interactive Chart.js visualizations and marketplace KPIs.
  - **Security Audit Trail**: Chronological ledger of administrative and system actions.

### Security & Reliability
- **Hardened Authentication (`src/auth.php`)**: `password_hash()` / `password_verify()`, CSRF token validation on all state-changing forms, HTTPOnly + SameSite cookies, 1-hour inactivity timeout with active-user keep-alive (`public/keepalive.php`), and brute-force lockout (5 failed attempts → 15-minute lock via `record_login_attempt` stored procedure).
- **Anti-Bot & HTTP Security Hardening (`src/functions.php`, `src/layout.php`, `public/.htaccess`)**: Off-screen honeypot fields + minimum submit-time traps and sliding-window rate limiting on public registration and recovery forms, plus HTTP security headers (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, and `HSTS` over HTTPS).
- **Safe Image Processing & Persistence (`src/upload.php`, `public/upload-serve.php`)**: Validates MIME headers and dimensions, re-encodes images with PHP GD (stripping 100% of EXIF/GPS metadata), blocks PHP execution in `public/uploads/.htaccess`, and mirrors uploaded images into the `uploaded_files` (`MEDIUMBLOB`) database table with automatic disk re-caching for ephemeral hosts like Render Free Tier.
- **Timezone Synchronization (`src/config.php`, `src/db.php`)**: Aligns both PHP (`Asia/Manila`) and MySQL session timezone (`+08:00`) so all timestamps, lockouts, and audit logs consistently record Philippine Time.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Vanilla PHP 8.2 (`declare(strict_types=1)`, PDO with prepared statements) |
| Database | MySQL 8 (Aiven Cloud MySQL / local MySQL) |
| Frontend | Bootstrap 5.3, Custom CSS Design System (Light/Dark Mode), Vanilla JS, Chart.js |
| Image Processing | PHP `gd` extension (JPEG, PNG, WebP) |
| Deployment | Docker (`php:8.2-apache`) on Render + Aiven MySQL |

---

## Database Architecture

Schema files: [`schema.sql`](schema.sql) (full local schema with routines/triggers), [`schema_deploy.sql`](schema_deploy.sql) (cloud deployment schema), [`seed.sql`](seed.sql) (initial admin & categories), [`Query.sql`](Query.sql) (application SQL reference), and [`ERD.pdf`](ERD.pdf).

- **Core Tables**: `users`, `seller_profiles`, `categories`, `services`, `service_images`, `orders`, `order_messages`, `order_deliverables`, `order_status_history`, `reports`, `login_logs`, `audit_logs`, `uploaded_files`, `recovery_requests`
- **SQL Views**:
  - `plaza_services` — active services joined with approved sellers, active categories, and primary images
  - `order_details` — full contract details with buyer and seller metadata
  - `admin_pending_sellers` — seller accreditation queue
  - `admin_users_list` — complete registered users directory with seller accreditation status
- **Triggers**:
  - `audit_order_status_change` — automatically logs every order status transition to `order_status_history`
  - `increment_revision_count` — automatically increments `orders.revision_count` when a buyer posts a `revision_note`
- **Stored Procedures**:
  - `place_order` — atomically validates service, generates `HRB-YYYY-XXXX` order number, creates order, and stores the initial brief
  - `submit_order_deliverable` — validates seller ownership and `in_progress` state, inserts versioned deliverable, and updates status to `submitted`
  - `record_login_attempt` — logs login attempts and enforces the 5-attempt / 15-minute lockout rule

---

## Project Structure

```text
Hiroba/
├── public/                 # Apache DocumentRoot (web-accessible files)
│   ├── index.php           # Marketplace Plaza
│   ├── service.php         # Service detail & checkout
│   ├── order.php           # Order workflow console (4-step state machine)
│   ├── dashboard.php       # Student & seller workspace
│   ├── settings.php        # Account settings & seller accreditation
│   ├── admin.php           # Hiroba Administrator Desk
│   ├── login.php           # Sign-in portal
│   ├── register.php        # Student registration
│   ├── report.php          # Community violation reporting
│   ├── service-new.php     # Create service listing
│   ├── service-edit.php    # Edit service listing
│   ├── service-hide.php    # Toggle service visibility
│   ├── keepalive.php       # Active-user session keep-alive endpoint
│   ├── upload-serve.php    # Persistent BLOB image restore & serve endpoint
│   ├── .htaccess           # Rewrite rule for auto-restoring uploads
│   ├── assets/             # CSS, JS, SVG sprite, background images
│   └── uploads/            # Local image cache (PHP execution disabled)
├── src/                    # Non-public backend modules
│   ├── config.php          # Environment loader & constants
│   ├── db.php              # PDO connection & transaction helpers
│   ├── auth.php            # Session, login, registration, role guards
│   ├── functions.php       # Escaping, CSRF, flash messages, formatting
│   ├── upload.php          # GD image processing & DB BLOB mirror
│   └── layout.php          # Shared header, navbar, footer, toast UI
├── Dockerfile              # PHP 8.2 Apache + pdo_mysql + gd + mod_rewrite
├── schema.sql              # Complete MySQL schema (tables, views, triggers, procedures)
├── schema_deploy.sql       # Cloud deployment schema
├── seed.sql                # Default admin account & 10 starter categories
├── Query.sql               # Reference SQL queries
├── ERD.pdf                 # Entity-Relationship Diagram
└── .env.example            # Environment variable template
```

---

## Local Setup Guide (XAMPP / Laragon / PHP + MySQL)

### Prerequisites
- PHP 8.2+ with `pdo_mysql` and `gd` extensions enabled
- MySQL 8.0+ (or MariaDB compatible with the schema)
- Apache with `mod_rewrite` enabled (or PHP built-in server)

### Steps
1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd Hiroba
   ```
2. **Import the database**
   - Open MySQL Workbench, phpMyAdmin, or the MySQL CLI.
   - Run `schema.sql` to create the `hiroba` database, tables, views, triggers, and stored procedures.
   - Run `seed.sql` to insert the default administrator account (`admin@hiroba.edu.ph`) and starter categories.
3. **Configure environment variables**
   - Copy `.env.example` to `.env` (or `.env.local`) and update your database credentials and `APP_URL`:
     ```env
     APP_NAME=Hiroba
     APP_ENV=local
     APP_DEBUG=true
     APP_URL=http://localhost/Hiroba/public

     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_NAME=hiroba
     DB_USER=root
     DB_PASS=

     SESSION_LIFETIME=3600
     CSRF_EXPIRY=7200
     COOKIE_SECURE=false
     ```
4. **Run the application**
   - Point Apache's DocumentRoot to `public/` (or access `http://localhost/Hiroba/public` under XAMPP/Laragon), or run:
     ```bash
     php -S localhost:8000 -t public
     ```
     *(If using `php -S`, set `APP_URL=http://localhost:8000` in `.env`.)*

---

## Cloud Deployment (Render + Aiven MySQL)

1. **Database (Aiven MySQL)**:
   - Create a MySQL service on Aiven and connect via MySQL Workbench.
   - Run the schema (`schema.sql` / `schema_deploy.sql` + stored procedures & triggers) and `seed.sql`.
2. **Web Service (Render)**:
   - Connect this GitHub repository on Render and choose **Docker** as the runtime (uses the included [`Dockerfile`](Dockerfile)).
   - Add the following **Environment Variables** in Render:
     - `APP_NAME=Hiroba`
     - `APP_ENV=production`
     - `APP_DEBUG=false`
     - `APP_URL=https://<your-render-service>.onrender.com`
     - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (from Aiven)
     - `SESSION_LIFETIME=3600`
     - `CSRF_EXPIRY=7200`
     - `COOKIE_SECURE=true`
3. **Deploy**: Render automatically builds the Docker image with `pdo_mysql`, `gd` (JPEG/PNG/WebP), and Apache `mod_rewrite`.

---

## How to Use Hiroba

1. **Register a Student Account**: Go to **Register**, fill in your name, university email, and password, agree to the Code of Conduct, and sign in.
2. **Order a Service (Buyer Flow)**:
   - Browse the **Plaza** (`index.php`), click a service, enter a detailed project brief (min. 10 characters), and click **Order Now**.
   - Track the order in **My Orders** (`dashboard.php`). Once the seller submits a deliverable (**Under Review**), click **Approve & Complete Order** or **Request Revisions**.
3. **Become a Seller (Seller Flow)**:
   - Go to **Account Settings** (`settings.php`), complete the **Seller Accreditation Desk** form (Student ID number, bio, avatar, and Student ID photo), and submit.
   - Once approved by an Administrator, click **New Service** in your Dashboard to publish listings and manage incoming client orders.
4. **Administer the Platform (Admin Flow)**:
   - Sign in with an administrator account to access **Admin Desk** (`admin.php`) for seller vetting, user directory lookup, community report moderation, category management, account unlock/password resets, analytics, and audit logs.
5. **Account Recovery**:
   - Students who forget their password or get locked out can click **Request Account Recovery** on the Sign In page (`login.php`) to submit their full name, registered university email, optional Student ID, and issue notes directly to the Admin Desk.
   - Requests appear in **Admin Desk → Account Recovery & Unlock** (`admin.php?tab=unlock`), where an Administrator can verify the matched User ID, click **Reset Password** to pre-fill the reset form, issue temporary credentials (which automatically resolves the pending request), or unlock a brute-force lockout.

---

## Development Team

- **Alfred Lim** — Project Leader
- **James Ivan Casalla**
- **Jamaica Orange Casallos**
- **Lawrence De Mesa**
- **Jomar Pangilinan**
- **Kirby Sedoro**

---

## License

This project is shared publicly for **academic evaluation and portfolio reference**. See the [`LICENSE`](LICENSE) file for terms and restrictions.
