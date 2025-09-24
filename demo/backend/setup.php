<?php
/**
 * J3M Audio Generator - Setup Script
 * Run this script to set up the database and initial configuration
 */

require_once 'config/config.php';

echo "J3M Audio Generator Setup\n";
echo "========================\n\n";

try {
    // Test database connection
    echo "1. Testing database connection...\n";
    $database = new Database();
    $conn = $database->getConnection();
    echo "   ✓ Database connection successful\n\n";
    
    // Read and execute schema
    echo "2. Creating database schema...\n";
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    
    if (!$schema) {
        throw new Exception("Could not read schema file");
    }
    
    // Split schema into individual statements
    $statements = array_filter(array_map('trim', explode(';', $schema)));
    
    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            try {
                $conn->exec($statement);
            } catch (PDOException $e) {
                // Ignore "table already exists" errors
                if (strpos($e->getMessage(), 'already exists') === false) {
                    throw $e;
                }
            }
        }
    }
    
    echo "   ✓ Database schema created successfully\n\n";
    
    // Create necessary directories
    echo "3. Creating directories...\n";
    $directories = [
        UPLOAD_DIR,
        AUDIO_DIR,
        __DIR__ . '/logs',
        __DIR__ . '/temp'
    ];
    
    foreach ($directories as $dir) {
        if (!file_exists($dir)) {
            if (mkdir($dir, 0755, true)) {
                echo "   ✓ Created directory: $dir\n";
            } else {
                echo "   ⚠ Could not create directory: $dir\n";
            }
        } else {
            echo "   ✓ Directory already exists: $dir\n";
        }
    }
    
    echo "\n";
    
    // Test file permissions
    echo "4. Testing file permissions...\n";
    $testFile = UPLOAD_DIR . 'test.txt';
    if (file_put_contents($testFile, 'test') && unlink($testFile)) {
        echo "   ✓ Upload directory is writable\n";
    } else {
        echo "   ⚠ Upload directory is not writable\n";
    }
    
    $testFile = AUDIO_DIR . 'test.txt';
    if (file_put_contents($testFile, 'test') && unlink($testFile)) {
        echo "   ✓ Audio directory is writable\n";
    } else {
        echo "   ⚠ Audio directory is not writable\n";
    }
    
    echo "\n";
    
    // Check PHP extensions
    echo "5. Checking PHP extensions...\n";
    $requiredExtensions = ['pdo', 'pdo_mysql', 'curl', 'json', 'mbstring'];
    
    foreach ($requiredExtensions as $ext) {
        if (extension_loaded($ext)) {
            echo "   ✓ $ext extension loaded\n";
        } else {
            echo "   ⚠ $ext extension not loaded\n";
        }
    }
    
    echo "\n";
    
    // Configuration check
    echo "6. Configuration check...\n";
    
    if (GOOGLE_TTS_API_KEY === 'your-google-cloud-api-key-here') {
        echo "   ⚠ Google TTS API key not configured\n";
        echo "   Please update GOOGLE_TTS_API_KEY in config/config.php\n";
    } else {
        echo "   ✓ Google TTS API key configured\n";
    }
    
    echo "\n";
    
    // Create .htaccess for security
    echo "7. Creating security files...\n";
    $htaccessContent = "Order Deny,Allow\nDeny from all\n";
    file_put_contents(__DIR__ . '/uploads/.htaccess', $htaccessContent);
    file_put_contents(__DIR__ . '/audio/.htaccess', $htaccessContent);
    echo "   ✓ Created .htaccess files for security\n";
    
    echo "\n";
    echo "Setup completed successfully!\n";
    echo "You can now start using the J3M Audio Generator.\n\n";
    
    echo "Next steps:\n";
    echo "1. Configure your Google Cloud TTS API key in config/config.php\n";
    echo "2. Set up a web server (Apache/Nginx) to serve the application\n";
    echo "3. Access the application through your web browser\n";
    echo "4. Default admin credentials: admin / admin123\n\n";
    
} catch (Exception $e) {
    echo "❌ Setup failed: " . $e->getMessage() . "\n";
    echo "Please check your database configuration and try again.\n";
    exit(1);
}
?>
