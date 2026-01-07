<?php
namespace App\Middleware;

class AdminMiddleware {
    /**
     * Check if user is admin
     */
    public static function handle() {
        // First check authentication
        AuthMiddleware::handle();
        
        // Then check admin role
        if (!isset($_SESSION["role"]) || $_SESSION["role"] !== 'admin') {
            $_SESSION['error_message'] = "Accès refusé. Vous devez être administrateur.";
            header("location: " . BASE_PATH . "babies/search");
            exit;
        }
        return true;
    }
}