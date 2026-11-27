# Smart Billing Trolley Management System

PHP + MySQL + Bootstrap 5 web app. Runs on XAMPP. No hardware. Payments are simulated.

## Run it
1. Install XAMPP. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder to `C:\xampp\htdocs\smart-billing-trolley` (folder name must match `BASE_URL` in `includes/functions.php`).
3. Open http://localhost/phpmyadmin -> Import -> select `database/database.sql` -> Go.
4. Open http://localhost/smart-billing-trolley/setup.php once. It creates the admin account and loads 51 sample products. Then **delete setup.php**.
5. Store: http://localhost/smart-billing-trolley/
   Admin: http://localhost/smart-billing-trolley/admin/login.php  (admin / Admin@123)

The pages load Bootstrap from a CDN, so the computer needs internet access.

## Demo payment rules
- Cash on Delivery: order placed, payment status Pending.
- UPI: ID like `name@bank` succeeds; an ID starting with `fail` fails.
- Card: any 16 digits succeeds; a number ending `0000` fails. Never type a real card.
- Failed payment: order saved as Cancelled, stock untouched, cart kept.

## Notes
- GST rates and discounts in the dataset are sample values; verify real rates before relying on them.
- "Download PDF" opens the print window; choose "Save as PDF". No Composer library needed.
- Optional: `database/products_seed.sql` holds the same products as SQL (use instead of the setup.php import).
- Config: DB login in `config/database.php`; store name/address in `includes/functions.php`.
