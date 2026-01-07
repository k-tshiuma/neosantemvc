<?php
// src/Config/hospital.php
// IMPORTANT: No whitespace or output before this tag!

require_once __DIR__ . '/bootstrap.php';

// Define BASE_PATH first - CRITICAL: This must match RewriteBase in .htaccess
if (!defined('BASE_PATH')) {
    define('BASE_PATH', $_ENV['BASE_PATH'] ?? '/neosantemvc/');
}

// Hospital configuration constants
if (!defined('HOSPITAL_NAME')) {
    define('HOSPITAL_NAME', $_ENV['HOSPITAL_NAME'] ?? 'CHU Renaissance');
}

if (!defined('HOSPITAL_ADDRESS')) {
    define('HOSPITAL_ADDRESS', $_ENV['HOSPITAL_ADDRESS'] ?? 'Ave De L\'hopital, Kinshasa, Congo - Kinshasa');
}

if (!defined('HOSPITAL_EMAIL')) {
    define('HOSPITAL_EMAIL', $_ENV['HOSPITAL_EMAIL'] ?? 'contacts@chu-renaissance.cd');
}

if (!defined('HOSPITAL_PHONE')) {
    define('HOSPITAL_PHONE', $_ENV['HOSPITAL_PHONE'] ?? '+243 823 419 373');
}

// Logo paths
if (!defined('HOSPITAL_LOGO')) {
    define('HOSPITAL_LOGO', BASE_PATH . 'assets/images/logo.png');
}

if (!defined('HOSPITAL_LOGO_PATH')) {
    define('HOSPITAL_LOGO_PATH', __DIR__ . '/../../public/assets/images/logo.png');
}