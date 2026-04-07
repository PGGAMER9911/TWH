# Database Setup and Query Reference (Auth + Contact + Dashboard)

This file contains:

- Full SQL setup commands
- App query commands currently used in login/register/session/dashboard flow
- Purpose of each query
- Security and debug notes

---

## 1) Environment Config (used by includes/db.php)

Set these environment variables in your server config (Apache/XAMPP virtual host or system env):

- DB_HOST (default: 127.0.0.1)
- DB_PORT (default: 3306)
- DB_NAME (default: twh_app)
- DB_USER (default: root)
- DB_PASS (default: empty)

---

## 2) Database and Tables Setup

Run all SQL below in MySQL/phpMyAdmin.

### Create database

```sql
CREATE DATABASE IF NOT EXISTS twh_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE twh_app;
```

### users (login/register)

```sql
CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('client', 'admin') NOT NULL DEFAULT 'client',
  chat_attachments_allowed TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  email_verified_at DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB;
```

### user_sessions (persistent session log)

```sql
CREATE TABLE IF NOT EXISTS user_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  session_id VARCHAR(128) NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  UNIQUE KEY uk_user_sessions_session_id (session_id),
  KEY idx_user_sessions_user_id (user_id),
  KEY idx_user_sessions_expires_at (expires_at),
  CONSTRAINT fk_user_sessions_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;
```

### login_attempts (audit/security)

```sql
CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_attempts_email_time (email, attempted_at),
  KEY idx_login_attempts_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;
```

### password_resets (optional)

```sql
CREATE TABLE IF NOT EXISTS password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_password_resets_token_hash (token_hash),
  KEY idx_password_resets_user_id (user_id),
  CONSTRAINT fk_password_resets_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;
```

### contact_requests (store submitted form)

```sql
CREATE TABLE IF NOT EXISTS contact_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  event_date DATE NULL,
  location VARCHAR(190) NULL,
  guest_count INT UNSIGNED NULL,
  services ENUM('photography', 'films', 'both') NULL,
  status ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  reject_reason TEXT NULL,
  status_updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_contact_requests_user_id (user_id),
  CONSTRAINT fk_contact_requests_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;
```

### client_projects, project_updates, delivery_files (dashboard)

```sql
CREATE TABLE IF NOT EXISTS client_projects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  status ENUM('planning', 'shooting', 'editing', 'review', 'delivered') NOT NULL DEFAULT 'planning',
  progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_client_projects_user_id (user_id),
  CONSTRAINT fk_client_projects_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_updates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_project_updates_project_id (project_id),
  CONSTRAINT fk_project_updates_project
    FOREIGN KEY (project_id) REFERENCES client_projects(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS delivery_files (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  file_url VARCHAR(500) NOT NULL,
  is_downloadable TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_delivery_files_project_id (project_id),
  CONSTRAINT fk_delivery_files_project
    FOREIGN KEY (project_id) REFERENCES client_projects(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  sender_role ENUM('admin', 'user') NOT NULL,
  message TEXT NOT NULL,
  file_url VARCHAR(255) NULL,
  file_type VARCHAR(40) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_messages_user_id (user_id),
  KEY idx_messages_created_at (created_at),
  CONSTRAINT fk_messages_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;
```

---

## 3) Auth Queries and Their Info

### A) Register flow

1. Check duplicate email

```sql
SELECT id
FROM users
WHERE email = ?
LIMIT 1;
```

Info: If a row exists, show message "Email already exists".

1. Insert new user

```sql
INSERT INTO users (first_name, last_name, email, password_hash)
VALUES (?, ?, ?, ?);
```

Info: Password must be stored using password_hash().

### B) Login flow

1. Fetch user by email

```sql
SELECT id, first_name, last_name, email, password_hash, role, is_active
FROM users
WHERE email = ?
LIMIT 1;
```

Info: Validate password with password_verify(). If fail, show "Invalid login credentials".

1. Update last login

```sql
UPDATE users
SET last_login_at = NOW()
WHERE id = ?;
```

1. Record login attempt

```sql
INSERT INTO login_attempts (email, ip_address, user_agent, success)
VALUES (?, ?, ?, ?);
```

---

## 4) Session Queries and Their Info

1. Insert active session

```sql
INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, expires_at)
VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY));
```

1. Verify session (for strict DB-backed checks)

```sql
SELECT us.user_id, u.email, u.role
FROM user_sessions us
JOIN users u ON u.id = us.user_id
WHERE us.session_id = ?
  AND us.revoked_at IS NULL
  AND us.expires_at > NOW()
  AND u.is_active = 1
LIMIT 1;
```

1. Revoke session on logout

```sql
UPDATE user_sessions
SET revoked_at = NOW()
WHERE session_id = ?;
```

---

## 5) Contact Form Persistence Query

```sql
INSERT INTO contact_requests (
  user_id, first_name, last_name, email, phone, event_date, location, guest_count, services, message
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?);
```

Info: This stores authenticated client inquiry data for dashboard fallback and audit.

---

## 6) Dashboard Data Queries

1. Get logged-in user profile

```sql
SELECT id, first_name, last_name, email, role, is_active
FROM users
WHERE id = ?
LIMIT 1;
```

1. Get latest project for user

```sql
SELECT id, title, status, progress_percent
FROM client_projects
WHERE user_id = ?
ORDER BY updated_at DESC
LIMIT 1;
```

1. Get project timeline

```sql
SELECT title, created_at
FROM project_updates
WHERE project_id = ?
ORDER BY created_at ASC
LIMIT 8;
```

1. Get latest updates

```sql
SELECT title, body
FROM project_updates
WHERE project_id = ?
ORDER BY created_at DESC
LIMIT 4;
```

1. Get delivery files

```sql
SELECT file_name, is_downloadable
FROM delivery_files
WHERE project_id = ?
ORDER BY created_at DESC
LIMIT 5;
```

1. Fallback if no project yet (show inquiry history)

```sql
SELECT event_date, location, message, created_at
FROM contact_requests
WHERE user_id = ?
ORDER BY created_at DESC
LIMIT 2;
```

---

## 7) Security Checklist

- Use prepared statements for every query.
- Escape output with htmlspecialchars() before rendering HTML.
- Store passwords only via password_hash().
- Verify with password_verify().
- Keep CSRF checks enabled for login/register/forms.
- Regenerate session ID after login.
- Revoke DB session row on logout.

---

## 8) Debug Notes

- Wrong URL typo check: use index.php (not indexphp).
- Redirect URLs should be sanitized before header redirect.
- If login works but dashboard is empty, verify user_id links in client_projects.
