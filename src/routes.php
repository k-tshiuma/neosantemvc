<?php
// src/routes.php

use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BabyController;
use App\Controllers\CertificateController;
use App\Middleware\GuestMiddleware;

error_log("Routes: Starting route registration");

$router = new Router();

// ============================================
// PUBLIC ROUTES (Guest only)
// ============================================
error_log("Routes: Registering public routes");

// FIXED: Changed from [GuestMiddleware::class . '::handle'] to just [GuestMiddleware::class, 'handle']
$router->group('', [GuestMiddleware::class, 'handle'], function($router) {
    error_log("Routes: Inside guest group");
    
    // Root redirect to login
    $router->get('/', function() {
        error_log("Routes: Root route (/) callback executing - redirecting to auth/login");
        \App\Core\Router::redirect('auth/login');
    });
    
    // Login page
    $router->get('/auth/login', [AuthController::class, 'showLoginForm']);
    error_log("Routes: Registered GET /auth/login");
    
    $router->post('/auth/login', [AuthController::class, 'login']);
    error_log("Routes: Registered POST /auth/login");
});

// ============================================
// AUTHENTICATED ROUTES
// ============================================
error_log("Routes: Registering authenticated routes");

// FIXED: Changed middleware format
$router->group('', [AuthMiddleware::class, 'handle'], function($router) {
    error_log("Routes: Inside auth group");
    
    // Logout
    $router->get('/auth/logout', [AuthController::class, 'logout']);
    error_log("Routes: Registered GET /auth/logout");
    
    // === BABY MANAGEMENT ===
    $router->group('/babies', [], function($router) {
        error_log("Routes: Inside babies group");
        
        // Search
        $router->get('/search', [BabyController::class, 'showSearchForm']);
        $router->post('/search', [BabyController::class, 'search']);
        error_log("Routes: Registered /babies/search");
        
        // Registration
        $router->get('/register', [BabyController::class, 'showRegistrationForm']);
        $router->post('/register', [BabyController::class, 'register']);
        error_log("Routes: Registered /babies/register");
        
        // Details
        $router->get('/details/{id}', [BabyController::class, 'showDetails']);
        error_log("Routes: Registered /babies/details/{id}");
        
        // Certificate generation
        $router->get('/certificate/{id}', [CertificateController::class, 'generate']);
        error_log("Routes: Registered /babies/certificate/{id}");
    });
    
    // === ADMIN ROUTES ===
    // FIXED: Changed middleware format
    $router->group('/admin', [AdminMiddleware::class, 'handle'], function($router) {
        error_log("Routes: Inside admin group");
        
        // Dashboard
        $router->get('/dashboard', [AdminController::class, 'dashboard']);
        error_log("Routes: Registered /admin/dashboard");
        
        $router->get('/', function() {
            error_log("Routes: Admin root (/) - redirecting to dashboard");
            \App\Core\Router::redirect('admin/dashboard');
        });
        
        // User management
        $router->post('/users/create', [AdminController::class, 'createUser']);
        $router->get('/users/edit/{id}', [AdminController::class, 'showEditForm']);
        $router->post('/users/edit/{id}', [AdminController::class, 'updateUser']);
        $router->post('/users/deactivate/{id}', [AdminController::class, 'deactivateUser']);
        error_log("Routes: Registered admin user management routes");
    });
});

// ============================================
// API ROUTES (Optional - for future use)
// ============================================
$router->group('/api', [AuthMiddleware::class, 'handle'], function($router) {
    // Example: Search babies via API
    $router->get('/babies/search', function() {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'data' => []]);
    });
});

error_log("Routes: Route registration complete");

return $router;