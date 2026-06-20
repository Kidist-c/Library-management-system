# 📚 Librarium — Full-Stack Library Management System
### PHP + MySQL Backend  ·  Vanilla HTML/CSS/JS Frontend  ·  XAMPP

---

## 📁 Final Project Structure

```
library-management-system/
│
├── index.html              ← Login page (entry point)
├── index.php               ← Auth gate (redirect to dashboard or login)
├── .htaccess               ← Apache security rules
│
├── /config
│   └── database.php        ← PDO connection (edit credentials here)
│
├── /includes
│   ├── helpers.php         ← jsonResponse, validate, logActivity, helpers
│   └── auth_check.php      ← requireAuth(), currentUser(), isAdmin()
│
├── /auth
│   ├── login.php           ← POST  – authenticate user, set session
│   ├── logout.php          ← POST  – destroy session
│   └── session.php         ← GET   – check if logged in, return user data
│
├── /books
│   ├── fetch_books.php     ← GET   – list/search/filter books
│   ├── search_books.php    ← GET   – advanced search with borrow stats
│   ├── add_book.php        ← POST  – add new book (admin only)
│   ├── edit_book.php       ← POST  – edit book (admin only)
│   └── delete_book.php     ← POST  – delete book (admin only)
│
├── /borrow
│   ├── borrow_book.php     ← POST  – issue a book to a student
│   ├── return_book.php     ← POST  – process a book return
│   └── borrowed_books.php  ← GET   – list all borrow records (with filters)
│
├── /users
│   ├── fetch_users.php     ← GET   – list users (admin only)
│   ├── add_user.php        ← POST  – add user (admin only)
│   ├── delete_user.php     ← POST  – delete user (admin only)
│   ├── update_user.php     ← POST  – toggle status / full update
│   └── settings.php        ← POST  – profile update & password change
│
├── /dashboard
│   ├── stats.php           ← GET   – all dashboard statistics + feeds
│   └── analytics.php       ← GET   – chart data for analytics page
│
├── /database
│   └── library.sql         ← Full schema + seed data (import this first)
│
├── /css
│   └── style.css           ← Complete design system
│
├── /js
│   └── script.js           ← All frontend logic (API-connected)
│
└── /pages
    ├── dashboard.html
    ├── books.html
    ├── borrow.html
    ├── users.html
    ├── search.html
    ├── analytics.html
    └── settings.html
```

---

## 🚀 Step-by-Step Setup on XAMPP

### Step 1 — Install XAMPP
1. Download from **https://www.apachefriends.org**
2. Run installer and select: ✅ Apache  ✅ MySQL  ✅ PHP
3. Install to default path: `C:\xampp\` (Windows) or `/opt/lampp/` (Linux)

### Step 2 — Start Services
1. Open **XAMPP Control Panel**
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**
4. Both should show green **Running** status

### Step 3 — Place the Project
Copy this entire folder into XAMPP's web root:
```
Windows:  C:\xampp\htdocs\library-management-system\
macOS:    /Applications/XAMPP/htdocs/library-management-system/
Linux:    /opt/lampp/htdocs/library-management-system/
```
**The folder must be named exactly `library-management-system`**

### Step 4 — Create the Database
1. Open your browser → **http://localhost/phpmyadmin**
2. Click **New** in the left sidebar
3. Database name: `librarium`
4. Collation: `utf8mb4_unicode_ci`
5. Click **Create**

### Step 5 — Import the SQL Schema
1. Click on the **librarium** database in the left sidebar
2. Click the **Import** tab at the top
3. Click **Choose File** → select `database/library.sql`
4. Click **Go** at the bottom
5. You should see: *Import has been successfully finished*

### Step 6 — Configure Database Connection
Open `config/database.php` and verify:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'librarium');
define('DB_USER', 'root');
define('DB_PASS', '');   // XAMPP default is empty
```
> If you set a MySQL root password, update `DB_PASS` accordingly.

### Step 7 — Run the Project
Open your browser and go to:
```
http://localhost/library-management-system/
```
You will be redirected to the login page.

---

## 🔑 Default Login Credentials

| Role    | Email                   | Password    |
|---------|-------------------------|-------------|
| Admin   | admin@librarium.com     | password123 |
| Admin   | sarah@librarium.com     | password123 |
| Student | marcus@students.edu     | password123 |
| Student | emily@students.edu      | password123 |
| Student | priya@students.edu      | password123 |

---

## 🔌 API Endpoint Reference

All endpoints return JSON:
```json
{ "success": true,  "data": { ... },    "message": "..." }
{ "success": false, "message": "Error description" }
```

### Authentication
| Method | Endpoint            | Description              |
|--------|---------------------|--------------------------|
| POST   | /auth/login.php     | Login (email+password)   |
| POST   | /auth/logout.php    | Destroy session          |
| GET    | /auth/session.php   | Check session / get user |

### Books
| Method | Endpoint                   | Params                              |
|--------|----------------------------|-------------------------------------|
| GET    | /books/fetch_books.php     | ?search=  ?genre=  ?status=  ?sort= |
| GET    | /books/search_books.php    | ?q=  ?genre=  ?availability=  ?tab= |
| POST   | /books/add_book.php        | title, author, isbn, genre, year, copies |
| POST   | /books/edit_book.php       | id + above fields                   |
| POST   | /books/delete_book.php     | id                                  |

### Borrow & Return
| Method | Endpoint                      | Params                          |
|--------|-------------------------------|---------------------------------|
| GET    | /borrow/borrowed_books.php    | ?status=  ?search=              |
| POST   | /borrow/borrow_book.php       | book_id, user_id, due_date      |
| POST   | /borrow/return_book.php       | id (borrow record id)           |

### Users
| Method | Endpoint                | Params                              |
|--------|-------------------------|-------------------------------------|
| GET    | /users/fetch_users.php  | ?role=  ?status=  ?search=          |
| POST   | /users/add_user.php     | full_name, email, password, role    |
| POST   | /users/delete_user.php  | id                                  |
| POST   | /users/update_user.php  | id + action (toggle_status/update)  |
| POST   | /users/settings.php     | action (update_profile/change_password) |

### Dashboard & Reports
| Method | Endpoint                   | Description              |
|--------|----------------------------|--------------------------|
| GET    | /dashboard/stats.php       | All dashboard statistics |
| GET    | /dashboard/analytics.php   | Chart data for analytics |

---

## 🔒 Security Features

- ✅ **Password hashing** — bcrypt (cost 12) via `password_hash()`
- ✅ **Prepared statements** — All DB queries use PDO with bound params
- ✅ **Session security** — `httponly`, `samesite=Strict`, ID regeneration on login
- ✅ **Role-based access** — `requireAuth('admin')` blocks non-admins from mutations
- ✅ **Input validation** — All inputs validated before DB touch
- ✅ **CORS control** — Only whitelisted origins in dev
- ✅ **SQL injection prevention** — Zero string concatenation in queries
- ✅ **.htaccess protection** — config/, includes/, .sql files blocked from web access
- ✅ **Error masking** — Internal errors logged, not exposed to client

---

## ⚠️ Troubleshooting

| Problem | Fix |
|---------|-----|
| Blank page / 500 error | Enable PHP errors: add `ini_set('display_errors',1);` to database.php temporarily |
| "Database connection failed" | Check DB_USER/DB_PASS in config/database.php; make sure MySQL is running |
| 404 on API calls | Make sure folder is named `library-management-system` exactly |
| Login loop | Clear browser cookies; check session.save_path is writable |
| "Access denied" in phpMyAdmin | Use username `root` with empty password (XAMPP default) |
| CORS errors | Make sure you're accessing via `http://localhost/...` not `file://` |

---

## 🛠 Extending the Project

### Add a new API endpoint
1. Create `module/action.php`
2. Add at top: `require_once '../config/database.php'; require_once '../includes/helpers.php'; require_once '../includes/auth_check.php';`
3. Call `setCorsHeaders(); requireMethod('POST'); requireAuth();`
4. Use `db()->prepare(...)` for queries
5. Return with `jsonSuccess($data)` or `jsonError($message)`

### Add a new frontend page
1. Copy any `pages/*.html` file
2. Update breadcrumb and active sidebar link
3. Add your `API.get(...)` call in the `DOMContentLoaded` handler
4. Wire it into the `switch(page)` block in `script.js` (or add inline)

---

*Librarium v2.0 — PHP 8+ · MySQL 8+ · XAMPP 8.x*
