# SMTP Setup (Gmail + PHPMailer)

## 1) Install PHPMailer

Run in project root:

```bash
composer install
```

If composer is not installed, install Composer first, then run the command above.

## 2) Configure SMTP Credentials (Environment Variables)

Set these variables in Apache VirtualHost or system environment:

- `SMTP_HOST=smtp.gmail.com`
- `SMTP_PORT=587`
- `SMTP_ENCRYPTION=tls`
- `SMTP_USERNAME=your-gmail@gmail.com`
- `SMTP_PASSWORD=your-gmail-app-password`
- `SMTP_FROM_EMAIL=your-gmail@gmail.com`
- `SMTP_FROM_NAME=The Wedding House`
- `SMTP_REPLY_TO=your-gmail@gmail.com` (optional)

## 3) Password Reset Flow

- Open `forgot-password.php`
- Submit account email
- System stores a hashed reset token in `password_resets`
- Email is sent via Gmail SMTP with reset link
- User opens `reset-password.php?token=...` and sets new password

## 4) Security Notes

- SMTP password is never hardcoded in source files
- Password reset token is stored as SHA-256 hash
- Reset links expire in 60 minutes
- Used reset tokens are marked with `used_at`
