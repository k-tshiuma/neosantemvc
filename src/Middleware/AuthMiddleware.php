<?php
namespace App\Middleware;

class AuthMiddleware {
    /**
     * Check if user is authenticated
     */
    public static function handle() {
        if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            header("location: " . BASE_PATH . "auth/login");
            exit;
        }
        return true;
    }
}