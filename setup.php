<?php
/**
 * Database Setup Script
 * Workflow System for Tertiary Institution
 */

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'workflow_system';

try {
    // Connect to MySQL server (without database)
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Setting up Workflow System Database...</h2>";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $database");
    echo "<p>✓ Database '$database' created successfully.</p>";
    
    // Connect to the database
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read and execute schema
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    $statements = explode(';', $schema);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    echo "<p>✓ Database schema created successfully.</p>";
    
    // Read and execute seed data
    $seedData = file_get_contents(__DIR__ . '/database/seed_data.sql');
    $statements = explode(';', $seedData);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    echo "<p>✓ Seed data inserted successfully.</p>";
    
    echo "<h3>Setup Complete!</h3>";
    echo "<p>You can now access the system at <a href='index.php'>index.php</a></p>";
    echo "<h4>Demo Login Credentials:</h4>";
    echo "<ul>";
    echo "<li><strong>Super Admin:</strong> superadmin / admin123</li>";
    echo "<li><strong>Admin:</strong> admin1 / admin123</li>";
    echo "<li><strong>Rector:</strong> rector1 / admin123</li>";
    echo "<li><strong>Bursar:</strong> bursar1 / admin123</li>";
    echo "<li><strong>Auditor:</strong> auditor1 / admin123</li>";
    echo "<li><strong>Staff:</strong> staff1 / admin123</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

