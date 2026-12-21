# SIP & SOUL Coffee — Loyalty Club

A small, multi-page PHP app for a coffee shop loyalty card. It uses PHP sessions and PDO with MySQL/MariaDB; it does not use SQLite.

## Run with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open `http://localhost/coffee%20shop%20loyality%20card/`. The public SIP & SOUL homepage is shown. The app creates the configured database, applies pending files in `database/migrations/`, and inserts starter rewards/settings automatically.
3. On first visit, create the shop owner account. Then use **Team** to create cashier sign-ins.

The folder name is intentionally `coffee shop loyality card`. Apache URLs encode its spaces as `%20`.
Requires PHP 8.0+ with `pdo_mysql`. If PHP displays a PDO driver error, enable `pdo_mysql` in `C:\xampp\php\php.ini` and restart Apache.

### Load synthetic sample data

After opening the app once to create its tables, select the `coffee_shop_loyalty` database in phpMyAdmin and import `database/sample_data.sql`. The script adds sample accounts, rewards, settings, promos, menu items, transactions, and notifications without deleting existing records. On a freshly initialized database, it leaves 20 rows in each app data table.

The demo accounts use phone numbers `+639000000001` through `+639000000020` and the shared password `CoffeeDemo2026!`; members can log in with their email or phone. The dataset is fictional; remove these demo accounts before using the app with real customers.

### Bring over the existing Node app’s records

If `C:\xampp\htdocs\coffee-loyalty\data\loyalty.db` exists, back up that file and the newly imported MySQL database first. Then run this in PowerShell:

```powershell
& 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\coffee shop loyality card\database\import_legacy_sqlite.php'
```

The importer is CLI-only, refuses to overwrite existing MySQL user/activity data, and leaves the SQLite file untouched. It reads the old SQLite file once; the PHP app itself stores data only in MySQL/MariaDB.

## Database connection

Defaults match a fresh XAMPP installation:

| Setting | Default |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `coffee_shop_loyalty` |
| `DB_USER` | `root` |
| `DB_PASSWORD` | empty |

Set environment variables if your local MySQL credentials differ. The app expects PHP’s `pdo_mysql` extension; XAMPP’s PHP normally includes it.

## Pages and folders

- `pages/login.php`, `register.php`, `setup.php` — access and first-run owner setup.
- `pages/card.php`, `history.php`, `profile.php` — member card, activity, and account details.
- `pages/home.php` — responsive public SIP & SOUL Coffee homepage and editable featured menu.
- `pages/counter.php` — member lookup by name, email, phone, or member code; QR scanning; staff-confirmed purchases; and reward redemption.
- `pages/admin.php`, `rewards.php`, `promos.php`, `staff.php`, `menu.php`, `transactions.php`, `settings.php` — admin dashboard and shop management. Admin pages use a side navigation; the counter and cashier/customer pages keep their compact navigation.
- `actions/` — POST handlers with CSRF checks and server-side validation.
- `includes/` — shared layout, authentication, and helpers.
- `config/database.php` — PDO connection.
- `database/initializer.php` — runs pending migrations when the app connects to MySQL/MariaDB.
- `database/migrations/` — ordered PHP migration files, recorded in `schema_migrations`. Each file returns a callable that accepts the PDO connection. The loyalty migrations add an editable 20-item placeholder menu, unique member emails, unique receipt references, and a nine-stamp reward-card default. Reward cards and promotions support optional JPG, PNG, or WebP artwork (up to 5 MB).
- `assets/uploads/` — local reward and promotion images uploaded by the shop administrator.
- `database/sample_data.sql` — optional synthetic data for local development and UI testing.
- `assets/css`, `assets/js`, `assets/images`, `assets/vendor` — design, page behavior, logo, and local QR libraries.

## Notes

- Purchase stamps count toward the visit and daily limits. Promotional, referral, and level-up bonuses do not.
- Staff must select an available stamp-qualifying menu item and enter a unique receipt reference before recording a purchase. Reward costs cannot exceed the configured card goal; redemption follows the configured rollover or reset rule.
- Menu items, prices, and contact details are placeholders until the café confirms them. Replace them in Coffee menu and the public site before launch.
- The default shop timezone is UTC+8. Set `TZ_OFFSET_HOURS` in the PHP environment if the shop uses another whole-hour offset.
- QR camera access requires `localhost` or HTTPS. Member-code lookup remains available without the camera.
- `config`, `includes`, and `database` deny direct web requests through their `.htaccess` files. Keep Apache’s `AllowOverride` enabled for this protection.
- This is intended for local development. Before public deployment, use a dedicated MySQL account, HTTPS, and non-default environment credentials.
