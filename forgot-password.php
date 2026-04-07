<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/mailer.php';

$errors = [];
$statusMessage = '';
$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors['csrf'] = 'Invalid request. Please refresh and try again.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_pdo_connection();
            $userStatement = $pdo->prepare('SELECT id, first_name, last_name, email, is_active FROM users WHERE email = ? LIMIT 1');
            $userStatement->execute([$email]);
            $user = $userStatement->fetch();

            if (is_array($user) && (int) ($user['is_active'] ?? 0) === 1) {
                $userId = (int) ($user['id'] ?? 0);
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);

                $cleanupStatement = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ? OR expires_at < NOW() OR used_at IS NOT NULL');
                $cleanupStatement->execute([$userId]);

                $insertStatement = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
                $insertStatement->execute([$userId, $tokenHash]);

                $fullName = trim(((string) ($user['first_name'] ?? '')) . ' ' . ((string) ($user['last_name'] ?? '')));
                $resetLink = app_absolute_url('reset-password.php?token=' . urlencode($token));

                $mailError = null;
                $isSent = sendResetEmail($email, $resetLink, $fullName, $mailError);

                if ($isSent) {
                    $statusMessage = 'Password reset email sent successfully. Please check your inbox.';
                } else {
                    $errors['mail'] = $mailError ?? 'Unable to send reset email right now.';
                }
            } else {
                // Keep response generic so account existence is not exposed.
                $statusMessage = 'If an account exists with this email, a reset link has been sent.';
            }
        } catch (Throwable $_error) {
            $errors['request'] = 'Unable to process your request right now. Please try again.';
        }
    }
}

$csrfToken = generate_csrf_token();

render_page_start('Forgot Password | The Wedding House', 'info');
?>
<section class="relative py-16 md:py-20">
    <div class="mx-auto w-[min(640px,92vw)]">
        <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-8">
            <p class="text-xs uppercase tracking-[0.26em] text-mint/85">Account Recovery</p>
            <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">Forgot your password?</h1>
            <p class="mt-3 text-sm text-mist/80">Enter your email and we will send you a secure password reset link.</p>

            <?php if (isset($errors['csrf'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['csrf'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if (isset($errors['mail'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['mail'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if (isset($errors['request'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['request'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if ($statusMessage !== ''): ?>
                <p class="mt-5 rounded-xl border border-emerald-300/35 bg-emerald-300/12 px-4 py-3 text-sm text-emerald-100"><?php echo htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <form method="post" action="forgot-password.php" class="mt-6 grid gap-4" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                <label>
                    Email
                    <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="email" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (isset($errors['email'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                </label>

                <button type="submit" class="btn-lift mt-2 inline-flex w-fit rounded-full bg-mint px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-deep">Send Reset Link</button>
            </form>

            <p class="mt-5 text-sm text-mist/78">Remembered your password? <a class="text-mint underline decoration-mint/40 underline-offset-4" href="login.php">Back to Login</a></p>
        </article>
    </div>
</section>
<?php render_page_end(); ?>
