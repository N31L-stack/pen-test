# Technocom Consultation Portal

A local PHP/MySQL demo site with a consultation form, a single administrator login, and an admin dashboard for viewing submitted consultations.

## How it works

```text
Browser → XAMPP Apache/PHP → MySQL
```

The login in `api/admin-login.php` accepts a JSON username and password, looks up the username with a prepared SQL statement, and checks the submitted password against the stored password hash. On success, it starts an authenticated PHP session. The admin dashboard and its data endpoints require that session.

The login is not intentionally vulnerable to SQL injection. Inquiry and admin data are meant to be synthetic for local testing.

## Requirements

- Windows
- XAMPP with Apache and PHP 8.x
- PHP's `pdo_mysql` extension enabled
- MySQL Community Server 8.x running locally as the `MySQL80` service
- MySQL Workbench for creating the database and application account

This setup uses the existing `MySQL80` service. In XAMPP, start **Apache**, but leave XAMPP's **MySQL** button stopped so two database servers do not compete for port `3306`.

## Quick setup

1. Put the project in `C:\xampp\htdocs\technocom`.
2. Start the `MySQL80` service in Windows if it is stopped.
3. Start **Apache** in the XAMPP Control Panel.
4. In MySQL Workbench, connect to **Local instance MySQL80** as the MySQL administrator and run [`schema.sql`](schema.sql). This creates the `technocom_lab` database and its tables.
5. In Workbench, create the limited `technocom_app` database account and grant it access to the project tables. Use the SQL in [MYSQL_SETUP.md](MYSQL_SETUP.md).
6. Add the database connection settings to `C:\xampp\apache\conf\httpd.conf`. The `DB_PASSWORD` setting must match the password assigned to `technocom_app`; it is not the website admin password. See [MYSQL_SETUP.md](MYSQL_SETUP.md).
7. Restart Apache.
8. Run [`scripts/create-admin.php`](scripts/create-admin.php) from PowerShell as described in [MYSQL_SETUP.md](MYSQL_SETUP.md). This creates the one website admin account and stores its password as a hash.
9. Open `http://localhost/technocom/`, submit a dummy consultation, then sign in through **Operations Portal** and open the **Consultation Admin Dashboard**.

For the complete commands, click-by-click Workbench steps, and troubleshooting, follow [MYSQL_SETUP.md](MYSQL_SETUP.md).

## Main files

- [`index.html`](index.html) — public site, inquiry form, and administrator sign-in UI
- [`api/admin-login.php`](api/admin-login.php) — validates admin credentials and starts the session
- [`admin.php`](admin.php) — session-protected consultation dashboard
- [`api/admin-inquiries.php`](api/admin-inquiries.php) — returns consultation records to an authenticated admin
- [`api/submit-inquiry.php`](api/submit-inquiry.php) — validates and saves consultation submissions
- [`schema.sql`](schema.sql) — creates the database tables
- [`MYSQL_SETUP.md`](MYSQL_SETUP.md) — full local setup guide

## Keep the demo local

Use synthetic names, email addresses, and addresses. Do not expose this XAMPP site or its database to the public internet. The admin dashboard displays submitted form records; it does not execute SQL supplied by a visitor.
