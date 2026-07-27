# MediRush.BD

A lightweight, single-tenant client and medical records manager built in native PHP (8.x) with PDO/MySQL and a Tailwind CDN interface. Designed for small clinics or pharmacy-style operations that need a simple, secure internal tool without the overhead of a full framework.

> **Description (for GitHub "About"):**
> Single-tenant PHP + MySQL app for managing client and medical records, with role-based access control, soft-delete/restore, live search, and a responsive Tailwind UI.

## Features

- **Authentication** — native PHP sessions, bcrypt password hashing (`password_hash`/`password_verify`), CSRF protection on every form, session-fixation protection (`session_regenerate_id`).
- **Role-based access control** — three roles:
  | Role | View | Add / Edit / Delete clients | Restore deleted clients | Manage users |
  |---|---|---|---|---|
  | **Admin** | ✅ | ✅ | ✅ | ✅ (create, assign roles, lock/unlock) |
  | **Editor** | ✅ | ✅ | ❌ | ❌ |
  | **Viewer** | ✅ | ❌ | ❌ | ❌ |

  Role and lock status are re-checked against the database on every request, so a lock or role change takes effect immediately — not just on the affected user's next login.
- **Soft delete** — deleting a client sets a `status` flag rather than removing the row, so medical history is preserved. Admins can view and restore deleted clients from a dedicated tab.
- **Live search** — type-ahead search across name, mobile, email, and medications, powered by a small AJAX endpoint (no page reload, no search button).
- **Auto logout** — sessions expire after 5 minutes of inactivity, enforced both server-side (session timestamp check) and client-side (JS idle timer).
- **Responsive UI** — a full data table on tablet/desktop, and a card-based layout on mobile, both fed by the same server-rendered partials so there's one source of truth for the data.
- **Modern, branded theme** — animated gradient login screen, consistent red/dark color scheme matching the MediRush.BD logo, smooth hover/transition states throughout.

## Tech Stack

- PHP 8.x (native — no framework)
- MySQL 8.x via PDO with prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`)
- Tailwind CSS (CDN build)
- Vanilla JavaScript (no build step, no bundler)

## Project Structure

```
medirush/
├── db.php                     # PDO connection config
├── auth.php                   # Session guard, CSRF helpers, role checks, idle-timeout enforcement
├── login.php / logout.php     # Authentication flow
├── index.php                  # Dashboard: search, active/deleted views, table + mobile cards
├── add_client.php             # Add client + medical info (transactional insert)
├── edit_client.php            # Edit client + medical info (transactional update)
├── delete_client.php          # Soft-delete a client
├── restore_client.php         # Restore a soft-deleted client (admin only)
├── create_user.php            # Create a user with a role (admin only)
├── manage_users.php           # List users, lock/unlock accounts (admin only)
├── change_password.php        # Self-service password change
├── partials/
│   ├── client_rows.php        # Shared table-row renderer (desktop/tablet)
│   └── client_cards.php       # Shared card renderer (mobile)
├── assets/
│   ├── logo.jpeg
│   └── idle-timeout.js        # Client-side inactivity timer
├── schema.sql                 # Full schema for a fresh install
├── migration_add_status.sql   # Adds soft-delete status column (existing installs)
├── migration_add_roles.sql    # Adds role + lock columns to users (existing installs)
└── nginx_medirush.conf        # Example Nginx vhost (PHP-FPM, hardening rules)
```

## Database Schema

Three tables:

- **`users`** — `id`, `username`, `password` (bcrypt hash), `role` (`admin`/`editor`/`viewer`), `is_locked`, `created_at`
- **`clients`** — `id`, `client_code`, `name`, `address`, `mobile`, `email`, `status` (1=active, 0=deleted), `created_at`
- **`medical_details`** — `id`, `client_id` (FK → `clients.id`, `ON DELETE CASCADE`), `medications`, `medicine_value`, `payment_method`, `remarks`, `created_at`

## Setup

### Fresh install

1. Import the schema:
   ```bash
   mysql -u root -p < schema.sql
   ```
   This creates the database, tables, and a default admin user:
   - Username: `admin`
   - Password: `ChangeMe@123` — **change this immediately after first login.**

2. Configure the database connection in `db.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).

3. Point your web server's document root at the project folder, with PHP-FPM handling `.php` requests. See `nginx_medirush.conf` for a reference Nginx vhost.

4. Required PHP extensions: `pdo_mysql`, `mbstring`. On RHEL/Oracle Linux 8:
   ```bash
   dnf install php-fpm php-pdo php-mysqlnd php-mbstring
   ```

### Upgrading an existing install

Run the migrations in order if you're updating from an earlier version of this app:
```bash
mysql -u root -p medirush_bd < migration_add_status.sql
mysql -u root -p medirush_bd < migration_add_roles.sql
```

## Security Notes

- All queries use PDO prepared statements with bound parameters — no raw string interpolation into SQL.
- CSRF tokens are required on every state-changing form (add/edit/delete/restore/create-user/lock-unlock/change-password).
- Passwords are hashed with `password_hash()` (bcrypt) and never stored or logged in plaintext.
- `partials/`, `.sql`, `.md`, and dotfiles are blocked from direct web access at the Nginx level (see `nginx_medirush.conf`) — they're meant to be `require`'d by PHP or read from the filesystem, not served directly.
- Sessions use `httponly` and `SameSite=Lax` cookies, are regenerated on login, and expire after 5 minutes of inactivity.

## License

Add your preferred license here (e.g. MIT) before publishing publicly.
