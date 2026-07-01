<?php
// LT POS Database Connection Configuration
// Version: 1.0

$dbPath = dirname(__DIR__) . '/database/pos.db';
$schemaPath = dirname(__DIR__) . '/database/schema.sql';
$logDir = dirname(__DIR__) . '/storage/logs';

// Ensure directories exist
if (!file_exists(dirname($dbPath))) {
    mkdir(dirname($dbPath), 0777, true);
}
if (!file_exists($logDir)) {
    mkdir($logDir, 0777, true);
}

$dbExists = file_exists($dbPath);

try {
    // Create PDO connection
    $pdo = new PDO("sqlite:" . $dbPath);
    
    // Set error mode to exceptions
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Enable Foreign Keys
    $pdo->exec("PRAGMA foreign_keys = ON;");
    
    // If database did not exist, run schema.sql to initialize
    if (!$dbExists && file_exists($schemaPath)) {
        $schemaSql = file_get_contents($schemaPath);
        // SQLite permits multiple statements in one exec() call via PDO
        $pdo->exec($schemaSql);
        
        // Log initialization
        $date = date('Y-m-d H:i:s');
        file_put_contents(
            $logDir . '/app.log', 
            "{$date} | System | INFO | Database initialized successfully from schema.sql" . PHP_EOL, 
            FILE_APPEND
        );
    }
    
    return $pdo;

} catch (PDOException $e) {
    // Log connection/execution error
    $date = date('Y-m-d H:i:s');
    $errorMessage = "{$date} | Database | ERROR | connection failed: " . $e->getMessage();
    file_put_contents($logDir . '/app.log', $errorMessage . PHP_EOL, FILE_APPEND);
    
    // Do not use die() or exit() directly as per Style Guide
    // Instead throw exception to be caught by the front controller
    throw new Exception("Koneksi database gagal. Silakan periksa log aplikasi.");
}
