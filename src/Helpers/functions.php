<?php
// src/Helpers/functions.php

/**
 * Generate unique ID (9 digits)
 * 
 * @param mysqli $conn Database connection
 * @param string $column Column name to check
 * @return string Unique 9-digit ID
 */
function generate_unique_id($conn, $column) {
    do {
        $id = str_pad(mt_rand(100000000, 999999999), 9, '0', STR_PAD_LEFT);
        $stmt = $conn->prepare("SELECT id_nouveau_ne FROM nouveau_nes WHERE $column = ?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();
    } while ($exists);
    
    return $id;
}

/**
 * Format date
 * 
 * @param string $date Date string
 * @param string $format Output format
 * @return string Formatted date
 */
function format_date($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

/**
 * Format datetime
 * 
 * @param string $datetime DateTime string
 * @param string $format Output format
 * @return string Formatted datetime
 */
function format_datetime($datetime, $format = 'd/m/Y à H:i') {
    if (empty($datetime)) return '';
    return date($format, strtotime($datetime));
}

/**
 * Display file size in human readable format
 * 
 * @param int $bytes Size in bytes
 * @return string
 */
function human_filesize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Truncate string
 * 
 * @param string $text Text to truncate
 * @param int $length Maximum length
 * @param string $suffix Suffix to append
 * @return string
 */
function str_limit($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Check if array is associative
 * 
 * @param array $array
 * @return bool
 */
function is_assoc_array($array) {
    if (!is_array($array) || empty($array)) {
        return false;
    }
    return array_keys($array) !== range(0, count($array) - 1);
}

/**
 * Debug helper - dump and die
 * 
 * @param mixed $data
 */
function dd($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    die();
}

/**
 * Debug helper - dump
 * 
 * @param mixed $data
 */
function dump($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
}