<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

$redirectTarget = resolve_auth_redirect_target($_POST['redirect'] ?? $_GET['redirect'] ?? '', 'dashboard.php');
$errors = [];
$formData = [
    'name' => '',
    'email' => '',
    'confirm_password' => '',
];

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

    $formData['name'] = trim((string) ($_POST['name'] ?? ''));
    $formData['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $formData['confirm_password'] = $confirmPassword;

    if ($formData['name'] === '') {
        $errors['name'] = 'Name is required.';
    }

    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Password and confirm password do not match.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_pdo_connection();

            $existsStatement = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $existsStatement->execute([$formData['email']]);
            if ($existsStatement->fetch()) {
                $errors['email'] = 'Email already exists';
            } else {
                $nameParts = split_full_name($formData['name']);
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $insertStatement = $pdo->prepare('INSERT INTO users (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)');
                $insertStatement->execute([
                    $nameParts['first_name'],
                    $nameParts['last_name'],
                    $formData['email'],
                    $hash,
                ]);

                $userId = (int) $pdo->lastInsertId();
                set_authenticated_user([
                    'id' => $userId,
                    'name' => $formData['name'],
                    'email' => $formData['email'],
                    'role' => 'user',
                ]);
                persist_user_session($userId);

                header('Location: ' . $redirectTarget, true, 302);
                exit;
            }
        } catch (Throwable $_error) {
            $errors['register'] = 'Unable to create account right now. Please try again.';
        }
    }
}

$csrfToken = generate_csrf_token();
$loginLink = 'login.php?redirect=' . rawurlencode($redirectTarget);

render_page_start('Register | The Wedding House', 'info');
?>
<section class="relative py-16 md:py-20">
    <div class="mx-auto w-[min(700px,92vw)]">
        <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-8">
            <p class="text-xs uppercase tracking-[0.26em] text-mint/85">Create Account</p>
            <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">Start your secure client access</h1>
            <p class="mt-3 text-sm text-mist/80">Create your account to receive updates, follow project milestones, and access final files securely.</p>

            <?php if (isset($errors['csrf'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['csrf'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if (isset($errors['register'])): ?>
                <p class="mt-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['register'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <form method="post" action="register.php?redirect=<?php echo rawurlencode($redirectTarget); ?>" class="mt-6 grid gap-4" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirectTarget, ENT_QUOTES, 'UTF-8'); ?>">

                <label>
                    Name
                    <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="text" name="name" value="<?php echo htmlspecialchars($formData['name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (isset($errors['name'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                </label>

                <label>
                    Email
                    <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="email" name="email" value="<?php echo htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (isset($errors['email'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                </label>

                <label>
                    Password
                    <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="password" name="password" required>
                    <?php if (isset($errors['password'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                </label>

                <label>
                    Confirm Password
                    <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="password" name="confirm_password" required>
                    <?php if (isset($errors['confirm_password'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['confirm_password'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                </label>

                <button type="submit" class="btn-lift mt-2 inline-flex w-fit rounded-full bg-mint px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-deep">Register</button>
            </form>

            <p class="mt-5 text-sm text-mist/78">Already have an account? <a class="text-mint underline decoration-mint/40 underline-offset-4" href="<?php echo htmlspecialchars($loginLink, ENT_QUOTES, 'UTF-8'); ?>">Login</a></p>
        </article>
    </div>
</section>
<?php render_page_end(); ?>
