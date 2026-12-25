<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

if (is_post()) {
    $token = $_POST['csrf_token'] ?? null;
    if (csrf_validate(is_string($token) ? $token : null)) {
        logout_user();
    }
} else {
    // Allow simple GET logout only if already logged in via a convenience link; still rotate session.
    logout_user();
}
set_flash('success', 'You have been signed out.');
redirect(u('/admin/login.php'));
