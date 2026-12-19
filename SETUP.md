# Running ndihmo.me locally with XAMPP (Windows)

## 1. Put the project in XAMPP's `htdocs` folder

The frontend calls the API under `http://localhost/ndihmo.me` (the default `BASE_URL` in `shared/config/app.php`), so the folder **must be named `ndihmo.me`** and live directly in `C:\xampp\htdocs`.

- With Git:
  ```
  cd C:\xampp\htdocs
  git clone https://github.com/kopreshikanita-cyber/ndihmo.me.git ndihmo.me
  ```
- Or download the ZIP from GitHub, extract it, rename the folder to `ndihmo.me` and move it to `C:\xampp\htdocs\ndihmo.me`.

Check that `C:\xampp\htdocs\ndihmo.me\frontend\index.php` exists.

## 2. Start Apache and MySQL

Open **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL** (both should turn green). Apache has to be on port **80** (the default).

## 3. Build the database file

Open Command Prompt or PowerShell and run:

```
C:\xampp\php\php.exe C:\xampp\htdocs\ndihmo.me\tools\build-sql.php --demo
```

This creates `C:\xampp\htdocs\ndihmo.me\database\ndihmo_full.sql` with all 6 schemas, the admin account and demo data. (Without `--demo` it only includes the admin account.)

## 4. Import the database

**Option A – phpMyAdmin (easiest):**

1. Open <http://localhost/phpmyadmin>
2. Click **Import**
3. Choose `C:\xampp\htdocs\ndihmo.me\database\ndihmo_full.sql`
4. Click **Go** / **Import**

The SQL file creates the `ndihmo_auth`, `ndihmo_users`, `ndihmo_requests`, `ndihmo_donations`, `ndihmo_distribution` and `ndihmo_admin` databases by itself — do not create them manually.

**Option B – command line:**

```
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\ndihmo.me\database\ndihmo_full.sql
```

(Add `-p` if the MySQL `root` user has a password.)

## 5. Open the site

Go to **<http://localhost/ndihmo.me/>** — it opens the home page.

- Home: <http://localhost/ndihmo.me/frontend/index.php>
- Request help: <http://localhost/ndihmo.me/frontend/kerko-ndihme.php>
- Offer help: <http://localhost/ndihmo.me/frontend/ofro-ndihme.php>
- Login: <http://localhost/ndihmo.me/frontend/kycu.php>
- API check: <http://localhost/ndihmo.me/api-gateway/index.php/health> (should return JSON with `"status":"ok"`)

## Test accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@ndihmo.me` | `Admin@2026` |
| Person in need | `arta.krasniqi@example.com` | `Test1234` |
| Donor | `driton.berisha@example.com` | `Test1234` |

You can also create a new account on the **Regjistrohu** page.

## Troubleshooting

- **"Unable to connect" / localhost doesn't load** — Apache and MySQL are not started in XAMPP, or Apache is on another port.
- **Apache runs on port 8080 instead of 80** — either switch Apache back to port 80 (XAMPP Control Panel → Config → `httpd.conf` → `Listen 80`), or change `BASE_URL` in `shared/config/app.php` to `http://localhost:8080/ndihmo.me`.
- **Project folder has a different name (e.g. `ndihmo.me-main`)** — rename it to `ndihmo.me`, or change `BASE_URL` in `shared/config/app.php` to match the folder name.
- **Page opens but shows errors like "Ndodhi një gabim..." or "Nuk u arrit lidhja..."** — MySQL is not running or the SQL file was not imported. Repeat steps 2–4. Open `api-gateway/index.php/help/categories` directly to see the exact error.
- **MySQL won't start** — another MySQL service is using port 3306. Stop it, or change the port in XAMPP and set `NDIHMO_DB_PORT` / edit `shared/config/app.php`.
- **`http://localhost/` shows a different project** — check `C:\xampp\apache\conf\extra\httpd-vhosts.conf` for virtual hosts pointing to other folders.
