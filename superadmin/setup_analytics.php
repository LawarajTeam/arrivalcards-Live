<?php
/**
 * Setup Analytics Tables
 * Run this script once to create the analytics database tables
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Try to authenticate
    requireAdmin();
}

echo "<h1>Analytics Database Setup</h1>";
echo "<pre>";

// Set error mode for better debugging
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
echo "Database connection: OK\n";
echo "Database name: " . $pdo->query("SELECT DATABASE()")->fetchColumn() . "\n\n";

try {
    // Read SQL files
    $sqlFiles = [
        'analytics_tables.sql',
        'add_view_count.sql'
    ];
    
    foreach ($sqlFiles as $file) {
        echo "\n========================================\n";
        echo "Executing: $file\n";
        echo "========================================\n";
        
        $sqlFile = __DIR__ . '/../' . $file;
        if (!file_exists($sqlFile)) {
            echo "❌ File not found: $file\n";
            continue;
        }
        
        $sql = file_get_contents($sqlFile);
        
        // Show raw SQL content for debugging
        echo "Raw SQL content:\n";
        echo str_repeat('-', 60) . "\n";
        echo substr($sql, 0, 500) . "...\n";
        echo str_repeat('-', 60) . "\n\n";
        
        // Split by semicolon and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        echo "Found " . count($statements) . " SQL statements\n\n";
        
        foreach ($statements as $idx => $statement) {
            // Skip empty statements
            if (empty($statement)) {
                continue;
            }
            
            // Remove comment lines from the statement
            $lines = explode("\n", $statement);
            $cleanedLines = [];
            foreach ($lines as $line) {
                $trimmedLine = trim($line);
                // Skip lines that are only comments
                if (empty($trimmedLine) || preg_match('/^--/', $trimmedLine)) {
                    continue;
                }
                $cleanedLines[] = $line;
            }
            
            $cleanedStatement = trim(implode("\n", $cleanedLines));
            
            // Skip if nothing left after removing comments
            if (empty($cleanedStatement)) {
                continue;
            }
            
            // Show first 150 chars of cleaned statement
            $preview = substr(str_replace(["\n", "\r", "\t"], ' ', $cleanedStatement), 0, 150);
            $preview = preg_replace('/\s+/', ' ', $preview);
            echo "Statement " . ($idx + 1) . ": " . $preview . "...\n";
            
            try {
                $result = $pdo->exec($cleanedStatement);
                echo "  ✓ SUCCESS (affected rows: " . ($result === false ? '0' : $result) . ")\n";
                
                // Check what was created
                if (stripos($cleanedStatement, 'CREATE TABLE') !== false) {
                    preg_match('/CREATE TABLE[^`]*`([^`]+)`/i', $cleanedStatement, $matches);
                    if ($matches) {
                        $tableName = $matches[1];
                        $check = $pdo->query("SHOW TABLES LIKE '$tableName'")->fetch();
                        echo "  → Table '$tableName' exists: " . ($check ? 'YES' : 'NO') . "\n";
                    }
                }
                
                if (stripos($cleanedStatement, 'ALTER TABLE') !== false) {
                    echo "  → Table altered successfully\n";
                }
                
                echo "\n";
            } catch (PDOException $e) {
                // Check if error is about table/column already exists
                if (strpos($e->getMessage(), 'already exists') !== false || 
                    strpos($e->getMessage(), 'Duplicate column') !== false) {
                    echo "  ℹ️ Already exists (skipped)\n\n";
                } else {
                    echo "  ❌ ERROR: " . $e->getMessage() . "\n";
                    echo "  Error Code: " . $e->getCode() . "\n\n";
                }
            }
        }
    }
    
    echo "\n========================================\n";
    echo "✅ Analytics Setup Complete!\n";
    echo "========================================\n\n";
    
    echo "Created tables:\n";
    echo "  - page_views (track all page visits)\n";
    echo "  - visitor_sessions (track user sessions)\n";
    echo "  - view_count column in countries table\n\n";
    
    echo "Next steps:\n";
    echo "1. Visit the Admin Analytics Dashboard:\n";
    echo "   " . APP_URL . "/superadmin/analytics.php\n\n";
    echo "2. Analytics will start tracking automatically\n";
    echo "3. Check back in 24 hours for initial data\n\n";
    
} catch (Exception $e) {
    echo "❌ Setup failed: " . $e->getMessage() . "\n";
}

echo "</pre>";

// Display verification queries
echo "<h2>Verification Queries</h2>";
echo "<pre>";

try {
    // Check if tables exist
    $tables = ['page_views', 'visitor_sessions'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
        if ($stmt->rowCount() > 0) {
            echo "✓ Table '{$table}' exists\n";
            
            // Get row count
            $count = $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
            echo "  Current records: {$count}\n\n";
        } else {
            echo "❌ Table '{$table}' does not exist\n";
        }
    }
    
    // Check view_count column
    $stmt = $pdo->query("SHOW COLUMNS FROM countries LIKE 'view_count'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Column 'view_count' exists in countries table\n";
    } else {
        echo "❌ Column 'view_count' does not exist in countries table\n";
    }
    
} catch (PDOException $e) {
    echo "Error checking tables: " . $e->getMessage() . "\n";
}

echo "</pre>";
?>
