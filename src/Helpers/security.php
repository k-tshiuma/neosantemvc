<?php
function check_login($redirect = 'login.php') {
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        header("location: " . BASE_PATH . $redirect);
        exit;
    }
}

function require_admin() {
    check_login();
    if ($_SESSION["role"] !== 'admin') {
        header("location: " . BASE_PATH . "public/babies/search.php");
        exit;
    }
}

function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}