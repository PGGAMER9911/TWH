<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

$redirectTarget = resolve_auth_redirect_target($_POST['redirect'] ?? $_GET['redirect'] ?? '', 'dashboard.php');
$errors = [];
$email = '';
$passwordResetSuccess = (string) ($_GET['reset'] ?? '') === 'success';

if (is_user_authenticated()) {
    $alreadyLoggedInTarget = is_admin_user()
        ? 'admin/dashboard.php'
        : resolve_auth_redirect_target($_GET['redirect'] ?? '', 'dashboard.php');
    header('Location: ' . $alreadyLoggedInTarget, true, 302);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors['csrf'] = 'Invalid request. Please try again.';
    }

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_pdo_connection();
            $statement = $pdo->prepare('SELECT id, first_name, last_name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
            $statement->execute([$email]);
            $user = $statement->fetch();

            $isValidUser = is_array($user)
                && (int) ($user['is_active'] ?? 0) === 1
                && password_verify($password, (string) ($user['password_hash'] ?? ''));

            record_login_attempt($email, $isValidUser);

            if (!$isValidUser) {
                $errors['login'] = 'Invalid login credentials';
            } else {
                $userId = (int) $user['id'];
                $updateLoginStatement = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
                $updateLoginStatement->execute([$userId]);

                $fullName = trim(((string) $user['first_name']) . ' ' . ((string) $user['last_name']));
                set_authenticated_user([
                    'id' => $userId,
                    'name' => $fullName === '' ? 'Client' : $fullName,
                    'email' => (string) $user['email'],
                    'role' => normalize_user_role((string) ($user['role'] ?? 'user')),
                ]);
                persist_user_session($userId);

                $targetAfterLogin = normalize_user_role((string) ($user['role'] ?? 'user')) === 'admin'
                    ? 'admin/dashboard.php'
                    : $redirectTarget;

                header('Location: ' . $targetAfterLogin, true, 302);
                exit;
            }
        } catch (Throwable $_error) {
            $errors['login'] = 'Unable to log in right now. Please try again.';
        }
    }
}

$csrfToken = generate_csrf_token();
$registerLink = 'register.php?redirect=' . rawurlencode($redirectTarget);

render_page_start('Login | The Wedding House', 'info');
?>
<section class="relative py-16 md:py-20">
    <div class="mx-auto w-[min(620px,92vw)]">
        <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-8">
            <p class="text-xs uppercase tracking-[0.26em] text-mint/85">Secure Access</p>
            <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">Log in to continue</h1>
            <p class="mt-3 text-sm text-mist/80">Sign in to track project status, receive updates, and access delivery files.</p>

            <?php if (isset($errors['csrf'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['csrf'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if (isset($errors['login'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['login'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if ($passwordResetSuccess): ?>
                <p class="mt-5 rounded-xl border border-emerald-300/35 bg-emerald-300/12 px-4 py-3 text-sm text-emerald-100">Password updated successfully. Please log in with your new password.</p>
            <?php endif; ?>

            <form method="post" action="login.php?redirect=<?php echo rawurlencode($redirectTarget); ?>" class="mt-6 grid gap-4" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirectTarget, ENT_QUOTES, 'UTF-8'); ?>">

                <label>
                    Email
                    <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="email" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (isset($errors['email'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                </label>

                <label>
                    Password
                    <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="password" name="password" required>
                    <?php if (isset($errors['password'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                </label>

                <p class="text-sm text-mist/78">
                    <a class="text-mint underline decoration-mint/40 underline-offset-4" href="forgot-password.php">Forgot password?</a>
                </p>

                <button type="submit" class="btn-lift mt-2 inline-flex w-fit rounded-full bg-mint px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-deep">Login</button>
            </form>

            <p class="mt-5 text-sm text-mist/78">New here? <a class="text-mint underline decoration-mint/40 underline-offset-4" href="<?php echo htmlspecialchars($registerLink, ENT_QUOTES, 'UTF-8'); ?>">Create an account</a></p>
        </article>
    </div>
</section>
<?php render_page_end(); ?>
