# Customer Loyalty Rewards System

A reward system for a factory that sells products in boxes. Each box carries a unique code. A customer enters the code, earns points and exchanges them for rewards.

## Features

**Customer**
- Register and log in with a mobile number and password
- Enter a box code to earn points
- Request rewards and see the status of each request

**Factory owner (admin)**
- Add products and set points per box
- Create batches of codes and download them as CSV
- Dispatch or block a batch
- Add rewards, approve or reject requests
- Monitor code attempts and suspicious users

## Fraud prevention

- Codes are random, 12 characters long, and can be used only once
- Only the SHA-256 hash of each code is stored
- Codes work only after their batch is dispatched
- After 5 wrong tries in 15 minutes, code entry is paused for that account
- Every attempt is logged

## Tech stack

PHP 8, MySQL/MariaDB (XAMPP), HTML and CSS. Database access uses PDO with prepared statements.

## Setup

1. Install XAMPP and start Apache and MySQL.
2. Copy this project to `xampp/htdocs/loyalty`.
3. In phpMyAdmin, import `schema.sql`.
4. In the phpMyAdmin SQL tab, create a database user with your own password:
   ```sql
   CREATE USER 'loyalty_user'@'localhost' IDENTIFIED BY 'choose_a_password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON loyalty_db.* TO 'loyalty_user'@'localhost';
   ```
5. Copy `.env.example` to `.env` and fill in that user and password. If MySQL is not on port 3306, set for example `DB_HOST="127.0.0.1;port=3307"`.
6. Open `http://localhost/loyalty/register.php` and create an account.
7. To make that account the admin, run:
   ```sql
   UPDATE loyalty_db.users SET role = 'admin' WHERE mobile = 'your_mobile_number';
   ```
   Log out and log in again.

## Pages

| Page | Purpose |
|---|---|
| `index.php` | Points balance and links |
| `redeem.php` | Enter a box code |
| `rewards.php` | Request and manage rewards |
| `admin.php` | Products and batches (admin) |
| `monitor.php` | Attempts and suspicious users (admin) |

## Limitations

- Mobile numbers are not verified by OTP
- Failed logins are not rate limited
- Not deployed online; it runs locally on XAMPP

## Note on commit history

The code was first built and run locally, then uploaded to GitHub feature by feature.
