Authentication & roles
======================

Overview
--------
This prototype now supports basic session-based authentication and two roles:

- admin — full access to create/update/delete (CRUD) kabupaten, subcategory, timeline, and values.
- viewer — can only view the chart (read-only).

Files added
-----------
- `auth.php` — helper functions for login checks and role enforcement
- `login.php` / `logout.php` — sign in and sign out
- `create_admin.php` — create an initial admin account (only works when no users exist)

Database
--------
`schema.sql` was updated to include a `users` table (username, password_hash, role).

Create initial admin
--------------------
1. If you have not created the schema in your database, run `schema.sql`.
2. If there are no users, visit `create_admin.php` in your browser and create an admin account.

Add viewer users (example SQL)
------------------------------
If you want to add a viewer user using SQL:

INSERT INTO users (username, password_hash, role) VALUES ('viewer1', '<HASH>', 'viewer');

To generate a password hash in PHP you can do (run in a PHP shell):
<?php echo password_hash('yourpassword', PASSWORD_DEFAULT); ?>

Self-registration
-----------------
Visitors can sign up for viewer accounts using `register.php`. Signed-up users will be created with role `viewer`.

Note: For security and clarity the app now requires users to sign in after registration — created accounts will not automatically log you in. After successful registration you'll be redirected to `login.php` where you must sign in to view the chart.

If you'd rather disable self-registration, remove `register.php` and delete its link from `login.php`.

Admin user management
---------------------
Admins can now manage users using the new `user_management.php` page (link available on the dashboard when signed in as admin). Features:

- See user list (username, role, created_at, active ban until)
- Temporarily ban a user by specifying a duration in minutes (sets `banned_until`)
- Unban a user (clears `banned_until`)
- Delete a user (admins cannot delete their own account and the last remaining admin cannot be deleted to prevent lockout)

When a user is banned, they cannot log in until the `banned_until` time passes.

Database upgrade note
---------------------
If you already have an existing `users` table from earlier versions and you don't have the `banned_until` column, run this migration SQL once in your database:

ALTER TABLE users ADD COLUMN banned_until DATETIME DEFAULT NULL;

Exporting & audit timeline
--------------------------
Admins have tools to export inputted values as CSV and to inspect the audit timeline:

- `export_values.php` — filter by kabupaten / subcategory / timeline and download matching rows as CSV.
- `audit_logs.php` — shows a recent timeline of events (login, view_chart, value_saved, admin actions) and allows CSV export and filtering by user, event, or date range.

Log categories and quick exports
------------------------------
- The audit timeline supports filtering by category now: All, Admin events, or Viewer events (use `?category=admin` or `?category=viewer`).
- Use the dashboard links for quick access to the audit timeline for admin-only or viewer-only logs.

- There is an instant "Export All Values (CSV) — immediate" link on the dashboard which downloads all rows from `values_table` without requiring any filters.

The audit table `audit_logs` was added to the schema. It captures user_id (if known), event_type, target table and id, a message, JSON details and timestamp.


Security notes
--------------
- Passwords are hashed using PHP's password_hash / password_verify (bcrypt/argon2 depending on PHP build).
- This prototype does not implement CSRF protection and has a minimal authentication flow. For production, add CSRF tokens, HTTPS, input validation, rate-limiting, strong password rules, and role-based management/auditing.
