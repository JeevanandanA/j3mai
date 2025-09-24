<?php
/**
 * Application Configuration
 * J3M - AI Textbook to Audio Generator
 */

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Application constants
define('APP_NAME', 'J3M Audio Generator');
define('APP_VERSION', '1.0.0');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('AUDIO_DIR', __DIR__ . '/../audio/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_FILE_TYPES', ['pdf', 'txt', 'doc', 'docx']);

// TTS Configuration
define('TTS_PROVIDER', 'google'); // google, azure, amazon
define('TTS_LANGUAGE', 'en-US');
define('TTS_VOICE', 'en-US-Wavenet-D');

// Google Cloud TTS API Key (replace with your actual key)
define('GOOGLE_TTS_API_KEY', 'your-google-cloud-api-key-here');

// Rate limiting
define('RATE_LIMIT_REQUESTS', 100); // requests per hour
define('RATE_LIMIT_WINDOW', 3600); // 1 hour in seconds

// Create necessary directories
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

if (!file_exists(AUDIO_DIR)) {
    mkdir(AUDIO_DIR, 0755, true);
}

// Include database configuration
require_once __DIR__ . '/database.php';
?>
