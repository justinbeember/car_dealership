<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$pdo = db();
if (is_logged_in()) {
    redirect(u('/admin/index.php'));
}

$error = '';
$email = '';

if (is_post()) {
    $token = $_POST['csrf_token'] ?? null;
    if (!csrf_validate(is_string($token) ? $token : null)) {
        $error = 'Security check failed. Please refresh and try again.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if ($email === '' || $password === '') {
            $error = 'Please enter your email and password.';
        } else {
            $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                login_user($user);
                set_flash('success', 'Welcome back, ' . $user['name'] . '.');
                redirect(u('/admin/index.php'));
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}

$pageTitle = 'Dealer Login | ' . APP_NAME;
$activeNav = '';
include __DIR__ . '/../includes/header.php';
?>
<section class="login-shell">
    <div class="container">
        <div class="card login-card">
            <p class="section-kicker">Dealer portal</p>
            <h1>Sign in</h1>
            <p class="form-intro">Access the dashboard, inventory manager, and lead inbox.</p>

            <?php if ($error): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(u('/admin/login.php')) ?>" class="stack-4" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label class="field-label" for="loginEmail">Email address</label>
                    <input class="field-input" id="loginEmail" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>" placeholder="admin@dealer.local">
                </div>
                <div class="field">
                    <label class="field-label" for="loginPassword">Password</label>
                    <input class="field-input" id="loginPassword" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password">
                </div>
                <button type="submit" class="btn-primary btn-block">Sign in</button>
            </form>

            <div class="demo-creds">
                <strong>Demo admin account</strong><br>
                Email: <code>admin@dealer.local</code><br>
                Password: <code>Admin@1234</code>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
