# FoundItems — Local Setup Guide

A community Lost & Found web application built with PHP, MySQL, and vanilla JavaScript. Runs on XAMPP.

---

## Prerequisites

- **XAMPP** (Apache + MySQL) — [xampp.apachefriends.org](https://www.apachefriends.org/)
- **VS Code** (recommended editor)
- A modern browser (Chrome 90+, Firefox 88+, Edge 90+, Safari 14+)

---

## 1. Place Files

Copy the `found-items-app` folder into your XAMPP `htdocs` directory:

```
C:\xampp\htdocs\found-items-app\
```

---

## 2. Import the Database

1. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Navigate to `http://localhost/phpmyadmin/`
3. Click **Databases** → create a new database named **`found_items_db`** (collation: `utf8mb4_general_ci`).
4. Select `found_items_db` in the left sidebar.
5. Go to the **Import** tab → click **Choose File** → select `items.sql` from the project root.
6. Click **Go** (or **Import**).

The schema seeds 7 tables and creates the default admin account automatically.

---

## 3. Configure Database Credentials

If your MySQL credentials differ from the XAMPP defaults, edit `includes/config.php`:

```php
$conn = mysqli_connect('localhost', 'root', '', 'found_items_db');
```

Change `'root'` and `''` to match your MySQL username and password.

---

## 4. Run the Project

1. Make sure Apache and MySQL are running in XAMPP.
2. Open your browser and go to:

```
http://localhost/found-items-app/
```

3. To edit files, open the folder in VS Code:
   **File → Open Folder → `C:\xampp\htdocs\found-items-app`**
   Save a file → refresh the browser to see changes.

---

## 5. Default Admin Account

Log in at `http://localhost/found-items-app/admin/admin_login.php`:

| Field    | Value       |
|----------|-------------|
| Username | `Admin`     |
| Password | `Admin@1234` |

> **Change this password** before deploying to a live server.

---

## 6. Contact & Support Configuration

The landing page displays support contact details pulled from two constants in `includes/config.php`:

```php
define('SUPPORT_EMAIL', 'support@found-items.local');
define('SUPPORT_PHONE', '+60 12-345 6789');
```

Update these values to your real contact details before going live.

---

## 7. Landing Page Sections

The home page (`index.php`) includes:

| Section | Description |
|---------|-------------|
| Hero | Headline + Get Started / Browse buttons |
| Stats | Live counts of approved items and registered users |
| How It Works | 3-step process (Register → Upload → Reunite) |
| Why Choose FoundItems | 4 feature highlights |
| Recently Found Items | Up to 3 latest approved listings from the database |
| Contact Us | Email, phone, and availability tiles |
| Footer | Navigation links + contact info |

---

## 8. Google Maps API Key

Location picking on the Add Item form uses Google Maps. Replace the placeholder key in `includes/config.php`:

```php
define('GOOGLE_MAPS_API_KEY', 'YOUR_KEY_HERE');
```

Enable **Maps JavaScript API** and **Geocoding API** in your Google Cloud Console project, and add HTTP referrer restrictions for your domain.

---

## 9. Browser Support

Built with standard HTML5, CSS3 (flexbox, grid, CSS variables), and vanilla ES6+ JavaScript.

- **Supported:** Chrome 90+, Firefox 88+, Edge 90+, Safari 14+
- **Not supported:** Internet Explorer
- Google Maps / geolocation failures fall back to a manual location text input automatically.

---

## 10. Project Notes

- The entire database schema (all 7 tables + admin seed) is in the single `items.sql` file — no separate migration steps.
- Uploaded item images are stored in the `uploads/` directory.
- `APP_DEBUG` in `includes/config.php` controls PHP error display — set to `false` on a live server.
- There is no "Forgot Password" feature; admins reset passwords directly in the database or via phpMyAdmin.
