<?php

function send_password_reset_email(string $email, string $recipientName, string $resetLink, ?string &$errorMessage = null): bool
{
    $errorMessage = null;

    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Invalid recipient email address.';
        return false;
    }

    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoloadPath)) {
        $errorMessage = 'PHPMailer is not installed. Install Composer and run: composer require phpmailer/phpmailer';
        return false;
    }

    require_once $autoloadPath;

    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        $errorMessage = 'PHPMailer classes are not available.';
        return false;
    }

    $config = require __DIR__ . '/mail-config.php';

    $smtpUsername = trim((string) ($config['username'] ?? ''));
    $smtpPassword = preg_replace('/\s+/', '', (string) ($config['password'] ?? '')) ?? '';
    if ($smtpUsername === '' || $smtpPassword === '') {
        $errorMessage = 'SMTP credentials are missing. Update includes/mail-config.php with Gmail and App Password.';
        return false;
    }

    $smtpHost = trim((string) ($config['host'] ?? 'smtp.gmail.com'));
    $smtpPort = 587;

    $fromEmail = strtolower(trim((string) ($config['from_email'] ?? '')));
    $fromName = trim((string) ($config['from_name'] ?? 'The Wedding House'));
    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Invalid sender email in includes/mail-config.php.';
        return false;
    }

    $replyTo = trim((string) ($config['reply_to'] ?? ''));

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUsername;
        $mail->Password = $smtpPassword;
        $mail->Port = $smtpPort;
        $mail->SMTPAutoTLS = true;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;

        $mail->setFrom($fromEmail, $fromName);
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($replyTo);
        } else {
            $mail->addReplyTo($fromEmail);
        }

        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = 'Reset your password - The Wedding House';

        $safeRecipientName = htmlspecialchars($recipientName !== '' ? $recipientName : 'Client', ENT_QUOTES, 'UTF-8');
        $safeResetLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

        $mail->Body = '
            <div style="font-family:Arial,sans-serif;line-height:1.6;color:#1a1a1a;max-width:620px;margin:0 auto;padding:20px;border:1px solid #e7e7e7;border-radius:10px;">
                <h2 style="margin-top:0;color:#0f2f2f;">Password Reset Request</h2>
                <p>Hi ' . $safeRecipientName . ',</p>
                <p>We received a request to reset your account password.</p>
                <p>
                    <a href="' . $safeResetLink . '" style="display:inline-block;background:#1f4f4f;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:6px;">Reset Password</a>
                </p>
                <p>If the button does not work, copy and paste this link into your browser:</p>
                <p><a href="' . $safeResetLink . '">' . $safeResetLink . '</a></p>
                <p>This link expires in 60 minutes.</p>
                <p>If you did not request this, please ignore this email.</p>
            </div>
        ';

        $mail->AltBody = "Password Reset Request\n\n"
            . 'Open this link to reset your password: ' . $resetLink . "\n\n"
            . 'This link expires in 60 minutes.';

        $mail->send();
        return true;
    } catch (Throwable $error) {
        $errorMessage = 'Unable to send reset email: ' . $error->getMessage();
        return false;
    }
}

function sendResetEmail(string $email, string $link, string $recipientName = '', ?string &$errorMessage = null): bool
{
    return send_password_reset_email($email, $recipientName, $link, $errorMessage);
}
