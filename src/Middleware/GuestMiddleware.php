<?php
namespace App\Middleware;

class GuestMiddleware {
    /**
     * Redirect if already logged in
     */
    public static function handle() {
        error_log("GuestMiddleware: Checking if user is already logged in");
        
        $isLoggedIn = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
        
        error_log("GuestMiddleware: User logged in status: " . ($isLoggedIn ? 'YES' : 'NO'));
        
        if ($isLoggedIn) {
            error_log("GuestMiddleware: User is logged in, redirecting to babies/search");
            header("location: " . BASE_PATH . "babies/search");
            exit;
        }
        
        error_log("GuestMiddleware: User is guest, allowing access");
        return true;
    }
}