# IT Desk Pro

A bilingual (English / Arabic) IT help desk ticketing system built with PHP and MySQL. Users submit support tickets, technicians work on them, and admins manage the whole system, with full RTL support for Arabic.

## Features

- **Role-based access control**: three roles (User, Technician, Admin) with different permissions
  - Users see and create only their own tickets
  - Technicians and admins see all tickets
  - Admins manage users and roles
- **Ticket management**: create tickets with a category and priority, filter by status, and view live counts on the dashboard
- **Ticket details**: comments, status changes (New, In Progress, Resolved, Closed), and assignment to a technician
- **Audit history**: every status change and assignment is logged with who did it and when
- **Bilingual interface**: English by default, with one-click switching to Arabic (automatic LTR/RTL layout). All UI text lives in language files, and categories are stored in both languages
- **Security**
  - Passwords hashed with `password_hash()`
  - CSRF tokens on every form
  - PDO prepared statements against SQL injection
  - Output escaping against XSS
  - Session ID regeneration on login
  - Server-side role checks on every protected page

## Tech Stack

- PHP 8+ (PDO)
- MySQL / MariaDB
- Bootstrap 5.3 (with RTL build for Arabic)
- Apache (XAMPP for local development)

## Project Structure

```
it-desk-pro/
├── app/
│   ├── config/
│   │   └── database.example.php   # copy to database.php and edit
│   ├── helpers/
│   │   └── auth.php               # sessions, i18n, CSRF, role checks
│   ├── lang/
│   │   ├── en.php                 # English strings
│   │   └── ar.php                 # Arabic strings
│   └── views/
│       ├── header.php
│       └── footer.php
├── public/                        # web root
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── tickets.php
│   ├── ticket_new.php
│   ├── ticket.php                 # details, comments, status, assignment
│   └── users.php                  # admin only
└── sql/
    ├── schema.sql                 # base tables
    ├── bilingual_migration.sql    # bilingual category/department names
    └── phase4_history.sql         # ticket history table
```

## Getting Started (XAMPP on Windows)

### 1. Clone the project

```bash
cd C:\xampp\htdocs
git clone https://github.com/vklou/it-desk-pro.git
```

### 2. Configure the database connection

```bash
cd it-desk-pro
copy app\config\database.example.php app\config\database.php
```

Open `app/config/database.php` and set your MySQL host, database name, username, and password. The XAMPP defaults are user `root` with an empty password.

### 3. Create the database

Start Apache and MySQL from the XAMPP Control Panel, then run the SQL files in this order:

```bash
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "CREATE DATABASE IF NOT EXISTS it_desk_pro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 it_desk_pro < sql\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 it_desk_pro < sql\bilingual_migration.sql
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 it_desk_pro < sql\phase4_history.sql
```

### 4. Create the first admin account

Generate a password hash:

```bash
C:\xampp\php\php.exe -r "echo password_hash('ChangeMe123!', PASSWORD_DEFAULT);"
```

Then insert the admin user in phpMyAdmin (SQL tab), pasting the hash:

```sql
INSERT INTO users (full_name, email, password_hash, role)
VALUES ('System Admin', 'admin@example.com', 'PASTE_HASH_HERE', 'admin');
```

### 5. Open the app

```
http://localhost/it-desk-pro/public/login.php
```

(Use `localhost:8080` if your Apache runs on port 8080.) Sign in as the admin, create technician and user accounts from the **Users** page, and start testing.

> **Note:** Change the default admin password before using this anywhere other than your own machine.

## Roles and Permissions

| Action                          | User | Technician | Admin |
|---------------------------------|:----:|:----------:|:-----:|
| Create tickets                  | Yes  | Yes        | Yes   |
| View own tickets                | Yes  | Yes        | Yes   |
| View all tickets                | No   | Yes        | Yes   |
| Comment on tickets              | Own  | All        | All   |
| Change status / assign tickets  | No   | Yes        | Yes   |
| Manage users and roles          | No   | No         | Yes   |

## Roadmap

- [ ] Search and advanced filters
- [ ] Statistics dashboard for technicians
- [ ] File attachments on tickets
- [ ] Email notifications
- [ ] Password reset flow

## License

This project is for learning and portfolio purposes. Add a license of your choice (for example MIT) before reusing it.
