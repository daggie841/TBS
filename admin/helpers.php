<?php
// helpers.php

// Output-escape to prevent XSS
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// CSRF token functions
function csrf_token() {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}
function verify_csrf_token($token) {
    return hash_equals($_SESSION['_csrf_token'] ?? '', $token ?? '');
}

// Simple rate limiting helper (sliding window)
function increment_login_attempt($pdo, $adminId = null, $username = null) {
    // Update by username (or adminId) to avoid revealing if user exists
    $sql = "UPDATE admins SET login_attempts = login_attempts + 1, last_attempt = NOW() WHERE username = :username";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':username' => $username]);
}
function reset_login_attempts($pdo, $username) {
    $sql = "UPDATE admins SET login_attempts = 0, last_attempt = NULL WHERE username = :username";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':username' => $username]);
}
