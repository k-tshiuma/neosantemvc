<?php
/**
 * NéoSanté Diagnostic Script
 * 
 * Place this file in: c:\xampp\htdocs\neosantemvc\public\diagnostic.php
 * Access it at: http://localhost/neosantemvc/public/diagnostic.php
 * 
 * This will help identify configuration issues.
 */

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>NéoSanté Diagnostics</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #007bff;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        h2 {
            color: #333;
            margin-top: 30px;
            font-size: 20px;
        }
        .check-item {
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
            border-left: 4px solid #ccc;
        }
        .check-item.success {
            background: #d4edda;
            border-left-color: #28a745;
        }
        .check-item.error {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
        .check-item.warning {
            background: #fff3cd;
            border-left-color: #ffc107;
        }
        .status {
            font-weight: bold;
            margin-right: 10px;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            overflow-x: auto;
            font-size: 13px;
        }
        .section {
            margin: 30px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏥 NéoSanté System Diagnostics</h1>
        <p>This page checks your NéoSanté installation for common issues.</p>

        <?php
        // Track overall status
        $allPassed = true;

        // 1. Check PHP Version
        echo "<div class='section'>";
        echo "<h2>1. PHP Configuration</h2>";
        
        $phpVersion = phpversion();
        $phpOK = version_compare($phpVersion, '7.4', '>=');
        echo "<div class='check-item " . ($phpOK ? "success" : "error") . "'>";
        echo "<span class='status'>" . ($phpOK ? "✓" : "✗") . "</span>";
        echo "PHP Version: <strong>" . $phpVersion . "</strong>";
        if (!$phpOK) {
            echo " <em>(Requires PHP 7.4 or higher)</em>";
            $allPassed = false;
        }
        echo "</div>";
        
        // Check required extensions
        $extensions = ['mysqli', 'mbstring', 'dom', 'zip'];
        foreach ($extensions as $ext) {
            $loaded = extension_loaded($ext);
            echo "<div class='check-item " . ($loaded ? "success" : "error") . "'>";
            echo "<span class='status'>" . ($loaded ? "✓" : "✗") . "</span>";
            echo "Extension: <strong>" . $ext . "</strong>";
            if (!$loaded) {
                $allPassed = false;
            }
            echo "</div>";
        }
        echo "</div>";

        // 2. Check File Structure
        echo "<div class='section'>";
        echo "<h2>2. File Structure</h2>";
        
        $basePath = dirname(__DIR__);
        $requiredFiles = [
            'vendor/autoload.php' => 'Composer Autoloader',
            'src/Config/bootstrap.php' => 'Bootstrap File',
            'src/Config/hospital.php' => 'Hospital Config',
            'src/Config/database.php' => 'Database Config',
            'src/Core/Router.php' => 'Router Class',
            '.env' => 'Environment File',
            '.htaccess' => 'Apache Config'
        ];
        
        foreach ($requiredFiles as $file => $label) {
            $fullPath = $basePath . '/' . $file;
            $exists = file_exists($fullPath);
            echo "<div class='check-item " . ($exists ? "success" : "error") . "'>";
            echo "<span class='status'>" . ($exists ? "✓" : "✗") . "</span>";
            echo $label . ": <code>" . $file . "</code>";
            if (!$exists) {
                echo "<br><small>Expected at: " . htmlspecialchars($fullPath) . "</small>";
                $allPassed = false;
            }
            echo "</div>";
        }
        echo "</div>";

        // 3. Check .env Configuration
        echo "<div class='section'>";
        echo "<h2>3. Environment Configuration</h2>";
        
        $envFile = $basePath . '/.env';
        if (file_exists($envFile)) {
            $envContent = file_get_contents($envFile);
            $envVars = [
                'DB_HOST' => 'Database Host',
                'DB_NAME' => 'Database Name',
                'DB_USER' => 'Database User',
                'BASE_PATH' => 'Application Base Path'
            ];
            
            foreach ($envVars as $var => $label) {
                $found = preg_match('/' . $var . '\s*=\s*(.+)/', $envContent, $matches);
                echo "<div class='check-item " . ($found ? "success" : "warning") . "'>";
                echo "<span class='status'>" . ($found ? "✓" : "⚠") . "</span>";
                echo $label . " (<code>" . $var . "</code>): ";
                if ($found) {
                    echo "<strong>" . htmlspecialchars(trim($matches[1], '"\'')) . "</strong>";
                } else {
                    echo "<em>Not set</em>";
                }
                echo "</div>";
            }
        } else {
            echo "<div class='check-item error'>";
            echo "<span class='status'>✗</span>";
            echo ".env file not found!";
            echo "</div>";
            $allPassed = false;
        }
        echo "</div>";

        // 4. Test Database Connection
        echo "<div class='section'>";
        echo "<h2>4. Database Connection</h2>";
        
        try {
            require_once $basePath . '/src/Config/bootstrap.php';
            
            $conn = new mysqli(
                $_ENV['DB_HOST'] ?? 'localhost',
                $_ENV['DB_USER'] ?? 'root',
                $_ENV['DB_PASS'] ?? '',
                $_ENV['DB_NAME'] ?? ''
            );
            
            if ($conn->connect_error) {
                throw new Exception($conn->connect_error);
            }
            
            echo "<div class='check-item success'>";
            echo "<span class='status'>✓</span>";
            echo "Database connection successful!";
            echo "</div>";
            
            // Check tables
            $tables = ['utilisateurs', 'nouveau_nes', 'examen_physique', 'tests_depistage'];
            foreach ($tables as $table) {
                $result = $conn->query("SHOW TABLES LIKE '$table'");
                $exists = $result && $result->num_rows > 0;
                echo "<div class='check-item " . ($exists ? "success" : "warning") . "'>";
                echo "<span class='status'>" . ($exists ? "✓" : "⚠") . "</span>";
                echo "Table: <strong>" . $table . "</strong>";
                echo "</div>";
            }
            
            $conn->close();
        } catch (Exception $e) {
            echo "<div class='check-item error'>";
            echo "<span class='status'>✗</span>";
            echo "Database connection failed: " . htmlspecialchars($e->getMessage());
            echo "</div>";
            $allPassed = false;
        }
        echo "</div>";

        // 5. Check Apache/Server Configuration
        echo "<div class='section'>";
        echo "<h2>5. Server Configuration</h2>";
        
        $modRewrite = function_exists('apache_get_modules') && in_array('mod_rewrite', apache_get_modules());
        echo "<div class='check-item " . ($modRewrite ? "success" : "warning") . "'>";
        echo "<span class='status'>" . ($modRewrite ? "✓" : "⚠") . "</span>";
        echo "mod_rewrite: ";
        if ($modRewrite) {
            echo "<strong>Enabled</strong>";
        } else {
            echo "<em>Cannot detect (may still work)</em>";
        }
        echo "</div>";
        
        echo "<div class='check-item success'>";
        echo "<span class='status'>✓</span>";
        echo "Document Root: <code>" . htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "</code>";
        echo "</div>";
        
        echo "<div class='check-item success'>";
        echo "<span class='status'>✓</span>";
        echo "Server Software: <code>" . htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'N/A') . "</code>";
        echo "</div>";
        echo "</div>";

        // 6. Check Permissions
        echo "<div class='section'>";
        echo "<h2>6. File Permissions</h2>";
        
        $writableDirs = [
            'public/assets/images' => 'Images Directory'
        ];
        
        foreach ($writableDirs as $dir => $label) {
            $fullPath = $basePath . '/' . $dir;
            if (file_exists($fullPath)) {
                $writable = is_writable($fullPath);
                echo "<div class='check-item " . ($writable ? "success" : "warning") . "'>";
                echo "<span class='status'>" . ($writable ? "✓" : "⚠") . "</span>";
                echo $label . ": " . ($writable ? "Writable" : "Not writable");
                echo "</div>";
            }
        }
        echo "</div>";

        // 7. Request Information
        echo "<div class='section'>";
        echo "<h2>7. Current Request Information</h2>";
        echo "<pre>";
        print_r([
            'REQUEST_URI' => $_SERVER['REQUEST_URI'] ?? 'N/A',
            'SCRIPT_NAME' => $_SERVER['SCRIPT_NAME'] ?? 'N/A',
            'SCRIPT_FILENAME' => $_SERVER['SCRIPT_FILENAME'] ?? 'N/A',
            'DOCUMENT_ROOT' => $_SERVER['DOCUMENT_ROOT'] ?? 'N/A',
            'HTTP_HOST' => $_SERVER['HTTP_HOST'] ?? 'N/A',
        ]);
        echo "</pre>";
        echo "</div>";

        // Summary
        echo "<div class='section'>";
        echo "<h2>Summary</h2>";
        if ($allPassed) {
            echo "<div class='check-item success'>";
            echo "<h3 style='margin:0'>✓ All critical checks passed!</h3>";
            echo "<p style='margin:10px 0 0 0'>Your NéoSanté installation appears to be correctly configured.</p>";
            echo "<p><a href='../index.php'>→ Go to Application</a></p>";
            echo "</div>";
        } else {
            echo "<div class='check-item error'>";
            echo "<h3 style='margin:0'>✗ Some issues were found</h3>";
            echo "<p style='margin:10px 0 0 0'>Please fix the errors above before proceeding.</p>";
            echo "</div>";
        }
        echo "</div>";
        ?>
    </div>
</body>
</html>