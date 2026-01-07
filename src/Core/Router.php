<?php
namespace App\Core;

class Router {
    private $routes = [];
    private $groupPrefix = '';
    private $groupMiddleware = [];
    
    public function get($uri, $callback, $middleware = []) {
        $this->addRoute('GET', $uri, $callback, $middleware);
    }
    
    public function post($uri, $callback, $middleware = []) {
        $this->addRoute('POST', $uri, $callback, $middleware);
    }
    
    public function any($uri, $callback, $middleware = []) {
        $this->addRoute('GET|POST', $uri, $callback, $middleware);
    }
    
    public function group($prefix, $middleware, $callback) {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;
        
        $this->groupPrefix .= $prefix;
        $this->groupMiddleware = array_merge($this->groupMiddleware, (array)$middleware);
        
        $callback($this);
        
        $this->groupPrefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }
    
    private function addRoute($method, $uri, $callback, $middleware = []) {
        $uri = $this->groupPrefix . $uri;
        $middleware = array_merge($this->groupMiddleware, (array)$middleware);
        
        $this->routes[] = [
            'method' => $method,
            'uri' => $uri,
            'callback' => $callback,
            'middleware' => $middleware
        ];
    }
    
    public function dispatch($requestUri, $requestMethod) {
        // Ensure URI is properly formatted
        $requestUri = strtok($requestUri, '?');
        $requestUri = '/' . trim($requestUri, '/');
        
        error_log("Router: Dispatching URI: " . $requestUri . " Method: " . $requestMethod);
        error_log("Router: Total routes registered: " . count($this->routes));
        
        foreach ($this->routes as $index => $route) {
            error_log("Router: Checking route #" . $index . " - Method: " . $route['method'] . " URI: " . $route['uri']);
            
            if (!$this->methodMatches($route['method'], $requestMethod)) {
                error_log("Router: Method doesn't match, skipping");
                continue;
            }
            
            $pattern = $this->convertToRegex($route['uri']);
            error_log("Router: Pattern: " . $pattern);
            
            if (preg_match($pattern, $requestUri, $matches)) {
                error_log("Router: MATCH FOUND!");
                array_shift($matches);
                
                // Execute middleware
                foreach ($route['middleware'] as $middlewareClass) {
                    error_log("Router: Executing middleware: " . $middlewareClass);
                    
                    if (is_string($middlewareClass) && strpos($middlewareClass, '::') !== false) {
                        // Static method call like 'AuthMiddleware::handle'
                        $result = call_user_func($middlewareClass);
                    } elseif (is_callable($middlewareClass)) {
                        $result = call_user_func($middlewareClass);
                    }
                    
                    if (isset($result) && $result === false) {
                        error_log("Router: Middleware returned false, stopping");
                        return;
                    }
                }
                
                error_log("Router: Executing callback");
                $response = $this->executeCallback($route['callback'], $matches);
                error_log("Router: Callback executed successfully");
                return $response;
            }
        }
        
        error_log("Router: No matching route found for: " . $requestUri);
        $this->handle404();
    }
    
    private function methodMatches($routeMethod, $requestMethod) {
        return strpos($routeMethod, $requestMethod) !== false;
    }
    
    private function convertToRegex($uri) {
        // Escape forward slashes for regex
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([a-zA-Z0-9_-]+)', $uri);
        // Make trailing slash optional
        $pattern = rtrim($pattern, '/');
        return '#^' . $pattern . '/?$#';
    }
    
private function executeCallback($callback, $params = []) {
    error_log("Router: executeCallback - Type: " . gettype($callback));
    
    // Handle closure/function callbacks
    if (is_callable($callback) && !is_array($callback)) {
        error_log("Router: Executing callable callback");
        return call_user_func_array($callback, $params);
    }
    
    // Handle array callbacks like [ControllerClass::class, 'method']
    if (is_array($callback) && count($callback) === 2) {
        list($controllerClass, $method) = $callback;
        
        error_log("Router: Array callback - Controller: " . $controllerClass . ", Method: " . $method);
        
        if (class_exists($controllerClass)) {
            // Check if controller needs $conn in constructor
            global $conn;
            
            // Try to instantiate with $conn, fallback to no parameters
            try {
                if (isset($conn)) {
                    $controllerInstance = new $controllerClass($conn);
                } else {
                    $controllerInstance = new $controllerClass();
                }
                error_log("Router: Controller instantiated: " . $controllerClass);
            } catch (\Exception $e) {
                error_log("Router: Failed to instantiate with \$conn, trying without");
                $controllerInstance = new $controllerClass();
            }
            
            if (method_exists($controllerInstance, $method)) {
                error_log("Router: Calling method: " . $method);
                return call_user_func_array([$controllerInstance, $method], $params);
            }
            
            error_log("Router: Method does not exist: " . $method);
            throw new \Exception("Method {$method} does not exist in {$controllerClass}");
        }
        
        error_log("Router: Controller class does not exist: " . $controllerClass);
        throw new \Exception("Controller class {$controllerClass} does not exist");
    }
    
    // Handle string callbacks like "ControllerName@methodName"
    if (is_string($callback) && strpos($callback, '@') !== false) {
        error_log("Router: Parsing controller@method callback: " . $callback);
        list($controller, $method) = explode('@', $callback);
        
        $controllerClass = "App\\Controllers\\{$controller}";
        error_log("Router: Controller class: " . $controllerClass);
        
        if (class_exists($controllerClass)) {
            global $conn;
            $controllerInstance = new $controllerClass($conn);
            error_log("Router: Controller instantiated");
            
            if (method_exists($controllerInstance, $method)) {
                error_log("Router: Calling method: " . $method);
                return call_user_func_array([$controllerInstance, $method], $params);
            } else {
                error_log("Router: Method does not exist: " . $method);
            }
        } else {
            error_log("Router: Controller class does not exist: " . $controllerClass);
        }
        
        throw new \Exception("Controller method not found: {$callback}");
    }
    
    error_log("Router: Unknown callback type - " . print_r($callback, true));
    throw new \Exception("Invalid callback type");
}
    
    private function handle404() {
        error_log("Router: Handling 404");
        http_response_code(404);
        
        // Check if we have a custom 404 view
        $notFoundView = __DIR__ . '/../Views/errors/404.php';
        if (file_exists($notFoundView)) {
            require $notFoundView;
        } else {
            echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>404 Not Found</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 50px;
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
        }
        p {
            color: #666;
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
        <h1>404</h1>
        <h2>Page Not Found</h2>
        <p>The page you are looking for could not be found.</p>
        <a href='" . (defined('BASE_PATH') ? BASE_PATH : '/') . "'>Return Home</a>
    </div>
</body>
</html>";
        }
        exit;
    }
    
    public static function redirect($url) {
        // Build absolute URL
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $fullUrl = $protocol . '://' . $host . BASE_PATH . ltrim($url, '/');
        
        error_log("Router: Redirecting to absolute URL: " . $fullUrl);
        header("Location: " . $fullUrl);
        exit;
    }
}