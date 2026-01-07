<?php
// src/Helpers/routing.php

/**
 * Generate URL for a route
 * 
 * @param string $path Route path
 * @param array $params Parameters to replace in route
 * @return string Full URL
 */
function route($path, $params = []) {
    $url = BASE_PATH . ltrim($path, '/');
    
    // Replace route parameters {id} with actual values
    foreach ($params as $key => $value) {
        $url = str_replace("{{$key}}", $value, $url);
    }
    
    return $url;
}

/**
 * Redirect to a route
 * 
 * @param string $path Route path
 * @param array $params Parameters
 */
function redirect($path, $params = []) {
    header("Location: " . route($path, $params));
    exit;
}

/**
 * Redirect back to previous page
 */
function back() {
    $previous = $_SERVER['HTTP_REFERER'] ?? BASE_PATH;
    header("Location: " . $previous);
    exit;
}

/**
 * Get current route/URL
 * 
 * @return string Current URI
 */
function current_url() {
    return $_SERVER['REQUEST_URI'];
}

/**
 * Check if current URL matches pattern
 * 
 * @param string $pattern Pattern to match
 * @return bool
 */
function is_active($pattern) {
    $currentPath = $_SERVER['REQUEST_URI'];
    return strpos($currentPath, $pattern) !== false;
}

/**
 * Generate CSRF token field for forms
 * 
 * @return string HTML input field
 */
function csrf_field() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $token = $_SESSION['csrf_token'];
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Get old input value (for form repopulation after validation errors)
 * 
 * @param string $key Input name
 * @param mixed $default Default value
 * @return mixed
 */
function old($key, $default = '') {
    return $_SESSION['old_input'][$key] ?? $default;
}

/**
 * Set old input for next request
 * 
 * @param array $data Input data
 */
function set_old_input($data) {
    $_SESSION['old_input'] = $data;
}

/**
 * Clear old input
 */
function clear_old_input() {
    unset($_SESSION['old_input']);
}

/**
 * Get flash message
 * 
 * @param string $key Message key
 * @return mixed
 */
function flash($key) {
    $value = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);
    return $value;
}

/**
 * Set flash message
 * 
 * @param string $key Message key
 * @param mixed $value Message value
 */
function set_flash($key, $value) {
    $_SESSION[$key] = $value;
}

/**
 * Get asset URL
 * 
 * @param string $path Asset path
 * @return string
 */
function asset($path) {
    return BASE_PATH . 'public/assets/' . ltrim($path, '/');
}