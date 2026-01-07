<?php
/**
 * NéoSanté Application Entry Point
 * 
 * This is the single entry point for all application requests.
 * All requests are routed through this file via .htaccess
 */

// CRITICAL: Start output buffering FIRST to allow headers to be sent later
ob_start();

// Error reporting based on environment
$devMode = true; // Set to false in production

if ($devMode) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// Debug: Log the request
error_log("=== REQUEST START ===");
error_log("Request URI: " . ($_SERVER['REQUEST_URI'] ?? 'NONE'));
error_log("Request Method: " . ($_SERVER['REQUEST_METHOD'] ?? 'NONE'));
error_log("Script Filename: " . __FILE__);

try {
    // 1. Load Composer autoloader
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        throw new \Exception("Composer autoload not found. Run 'composer install'");
    }
    require_once $autoloadPath;
    error_log("✓ Autoloader loaded");

    // 2. Load bootstrap (session, environment, error handling)
    $bootstrapPath = __DIR__ . '/../src/Config/bootstrap.php';
    if (!file_exists($bootstrapPath)) {
        throw new \Exception("Bootstrap file not found at: " . $bootstrapPath);
    }
    require_once $bootstrapPath;
    error_log("✓ Bootstrap loaded");

    // 3. Load hospital configuration (defines BASE_PATH constant)
    $hospitalPath = __DIR__ . '/../src/Config/hospital.php';
    if (!file_exists($hospitalPath)) {
        throw new \Exception("Hospital config not found at: " . $hospitalPath);
    }
    require_once $hospitalPath;
    error_log("✓ Hospital config loaded - BASE_PATH: " . BASE_PATH);

    // 4. Load database configuration
    $databasePath = __DIR__ . '/../src/Config/database.php';
    if (!file_exists($databasePath)) {
        throw new \Exception("Database config not found at: " . $databasePath);
    }
    require_once $databasePath;
    error_log("✓ Database loaded");

    // 5. Load helpers
    require_once __DIR__ . '/../src/Helpers/functions.php';
    require_once __DIR__ . '/../src/Helpers/security.php';
    require_once __DIR__ . '/../src/Helpers/routing.php';
    error_log("✓ Helpers loaded");

    // 6. Load Core Router
    require_once __DIR__ . '/../src/Core/Router.php';
    error_log("✓ Router loaded");

    // 7. Load middleware
    require_once __DIR__ . '/../src/Middleware/AuthMiddleware.php';
    require_once __DIR__ . '/../src/Middleware/AdminMiddleware.php';
    require_once __DIR__ . '/../src/Middleware/GuestMiddleware.php';
    require_once __DIR__ . '/../src/Middleware/CsrfMiddleware.php';
    error_log("✓ Middleware loaded");

    // 8. Load controllers
    require_once __DIR__ . '/../src/Controllers/AuthController.php';
    require_once __DIR__ . '/../src/Controllers/BabyController.php';
    require_once __DIR__ . '/../src/Controllers/AdminController.php';
    require_once __DIR__ . '/../src/Controllers/CertificateController.php';
    error_log("✓ Controllers loaded");

    // 9. Load routes
    $routesPath = __DIR__ . '/../src/routes.php';
    if (!file_exists($routesPath)) {
        throw new \Exception("Routes file not found at: " . $routesPath);
    }
    $router = require_once $routesPath;
    error_log("✓ Routes loaded");

    // 10. Get request details
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // 11. Clean the request URI
    $basePath = defined('BASE_PATH') ? rtrim(BASE_PATH, '/') : '';
    if (!empty($basePath) && strpos($requestUri, $basePath) === 0) {
        $requestUri = substr($requestUri, strlen($basePath));
        error_log("Stripped base path. New URI: " . $requestUri);
    }

    // Remove query string
    $requestUri = strtok($requestUri, '?');

    // Ensure URI is not empty and starts with a slash
    $requestUri = empty($requestUri) ? '/' : $requestUri;
    if ($requestUri[0] !== '/') {
        $requestUri = '/' . $requestUri;
    }

    error_log("Final cleaned URI: " . $requestUri);
    error_log("Method: " . $requestMethod);

    // 12. Dispatch the request
    error_log("Dispatching to router...");
    $router->dispatch($requestUri, $requestMethod);
    
    error_log("=== REQUEST END (Success) ===");
    
    // Flush output buffer
    ob_end_flush();

} catch (\Exception $e) {
    // Log error
    error_log("=== ERROR OCCURRED ===");
    error_log("Error Message: " . $e->getMessage());
    error_log("Error File: " . $e->getFile() . " (Line " . $e->getLine() . ")");
    error_log("Stack trace: " . $e->getTraceAsString());
    error_log("=== REQUEST END (Error) ===");
    
    // Show error page
    if ($devMode) {
        http_response_code(500);
        echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Application Error</title>
    <style>
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            padding: 40px; 
            background: #f5f5f5;
            margin: 0;
        }
        .error-container { 
            background: white; 
            padding: 30px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 1000px;
            margin: 0 auto;
        }
        h1 { 
            color: #dc3545; 
            margin-top: 0;
            font-size: 28px;
        }
        h3 {
            color: #333;
            margin-top: 30px;
            font-size: 18px;
        }
        p { 
            margin: 10px 0;
            line-height: 1.6;
        }
        strong {
            color: #333;
        }
        pre { 
            background: #f8f9fa; 
            padding: 15px; 
            border-radius: 4px; 
            overflow-x: auto;
            border-left: 3px solid #dc3545;
            font-size: 13px;
            line-height: 1.4;
        }
        .info {
            background: #e7f3ff;
            border-left: 3px solid #0066cc;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .back-link:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class='error-container'>
        <h1>🚨 Application Error</h1>
        
        <div class='info'>
            <p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
            <p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>
            <p><strong>Line:</strong> " . $e->getLine() . "</p>
        </div>
        
        <h3>Stack Trace:</h3>
        <pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>
        
        <h3>Request Information:</h3>
        <pre>" . htmlspecialchars(print_r([
            'REQUEST_URI' => $_SERVER['REQUEST_URI'] ?? 'N/A',
            'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'] ?? 'N/A',
            'SCRIPT_FILENAME' => $_SERVER['SCRIPT_FILENAME'] ?? 'N/A',
            'BASE_PATH' => defined('BASE_PATH') ? BASE_PATH : 'NOT DEFINED',
        ], true)) . "</pre>
        
        <a href='" . (defined('BASE_PATH') ? BASE_PATH : '/') . "' class='back-link'>← Return Home</a>
    </div>
</body>
</html>";
    } else {
        http_response_code(500);
        echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>500 Internal Server Error</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            padding: 40px; 
            text-align: center; 
            background: #f5f5f5; 
        }
        .error-box { 
            background: white; 
            padding: 40px; 
            border-radius: 8px; 
            display: inline-block;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { 
            color: #dc3545; 
            font-size: 72px; 
            margin: 0; 
        }
        h2 {
            color: #333;
            margin: 20px 0;
        }
        p { 
            color: #6c757d; 
        }
        a {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class='error-box'>
        <h1>500</h1>
        <h2>Internal Server Error</h2>
        <p>Something went wrong. Please try again later.</p>
        <a href='" . (defined('BASE_PATH') ? BASE_PATH : '/') . "'>Return Home</a>
    </div>
</body>
</html>";
    }
}