<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

$errors = [];
$token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));

if ($token === '' || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
    $errors['token'] = 'Invalid or missing password reset token.';
}

$tokenHash = hash('sha256', $token);

if (empty($errors) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors['csrf'] = 'Invalid request. Please refresh and try again.';
    }

    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }

    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Please confirm your password.';
    }

    if ($password !== '' && $confirmPassword !== '' && !hash_equals($password, $confirmPassword)) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_pdo_connection();

            $resetStatement = $pdo->prepare(
                'SELECT pr.id, pr.user_id '
                . 'FROM password_resets pr '
                . 'JOIN users u ON u.id = pr.user_id '
                . 'WHERE pr.token_hash = ? '
                . 'AND pr.used_at IS NULL '
                . 'AND pr.expires_at > NOW() '
                . 'AND u.is_active = 1 '
                . 'LIMIT 1'
            );
            $resetStatement->execute([$tokenHash]);
            $resetRow = $resetStatement->fetch();

            if (!is_array($resetRow)) {
                $errors['token'] = 'Reset link is invalid or has expired.';
            } else {
                $userId = (int) ($resetRow['user_id'] ?? 0);
                $resetId = (int) ($resetRow['id'] ?? 0);
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $pdo->beginTransaction();

                $updateUserStatement = $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
                $updateUserStatement->execute([$passwordHash, $userId]);

                $markUsedStatement = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ? LIMIT 1');
                $markUsedStatement->execute([$resetId]);

                $revokeSessionsStatement = $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL');
                $revokeSessionsStatement->execute([$userId]);

                $pdo->commit();
                header('Location: login.php?reset=success', true, 302);
                exit;
            }
        } catch (Throwable $_error) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['request'] = 'Unable to reset password right now. Please try again.';
        }
    }
}

$csrfToken = generate_csrf_token();

render_page_start('Reset Password | The Wedding House', 'info');
?>
<section class="relative py-16 md:py-20">
    <div class="mx-auto w-[min(640px,92vw)]">
        <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-8">
            <p class="text-xs uppercase tracking-[0.26em] text-mint/85">Account Recovery</p>
            <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">Reset your password</h1>
            <p class="mt-3 text-sm text-mist/80">Choose a new password for your account.</p>

            <?php if (isset($errors['token'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['token'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if (isset($errors['csrf'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['csrf'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if (isset($errors['request'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['request'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if (!isset($errors['token'])): ?>
                <form method="post" action="reset-password.php" class="mt-6 grid gap-4" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

                    <label>
                        New Password
                        <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="password" name="password" required>
                        <?php if (isset($errors['password'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                    </label>

                    <label>
                        Confirm Password
                        <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="password" name="confirm_password" required>
                        <?php if (isset($errors['confirm_password'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['confirm_password'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                    </label>

                    <button type="submit" class="btn-lift mt-2 inline-flex w-fit rounded-full bg-mint px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-deep">Update Password</button>
                </form>
            <?php endif; ?>
        </article>
    </div>
</section>
<?php render_page_end(); ?>
