<?php
/**
 * Authentication API Endpoints
 * J3M - AI Textbook to Audio Generator
 */

require_once '../config/config.php';
require_once '../classes/User.php';
require_once '../classes/Session.php';

class AuthAPI {
    private $user;
    private $session;
    
    public function __construct() {
        $this->user = new User();
        $this->session = new Session();
    }
    
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $action = $_GET['action'] ?? '';
        
        try {
            switch ($method) {
                case 'POST':
                    switch ($action) {
                        case 'register':
                            return $this->register();
                        case 'login':
                            return $this->login();
                        case 'logout':
                            return $this->logout();
                        case 'refresh':
                            return $this->refreshToken();
                        default:
                            throw new Exception('Invalid action');
                    }
                    break;
                    
                case 'GET':
                    switch ($action) {
                        case 'profile':
                            return $this->getProfile();
                        case 'verify':
                            return $this->verifyToken();
                        default:
                            throw new Exception('Invalid action');
                    }
                    break;
                    
                case 'PUT':
                    switch ($action) {
                        case 'profile':
                            return $this->updateProfile();
                        case 'password':
                            return $this->updatePassword();
                        default:
                            throw new Exception('Invalid action');
                    }
                    break;
                    
                default:
                    throw new Exception('Method not allowed');
            }
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
    
    private function register() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validate input
        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            throw new Exception('Username, email, and password are required');
        }
        
        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }
        
        // Validate password strength
        if (strlen($data['password']) < 8) {
            throw new Exception('Password must be at least 8 characters long');
        }
        
        // Check if user already exists
        if ($this->user->findByEmail($data['email'])) {
            throw new Exception('Email already registered');
        }
        
        if ($this->user->findByUsername($data['username'])) {
            throw new Exception('Username already taken');
        }
        
        // Create user
        $userId = $this->user->create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'first_name' => $data['first_name'] ?? '',
            'last_name' => $data['last_name'] ?? ''
        ]);
        
        if (!$userId) {
            throw new Exception('Failed to create user');
        }
        
        // Create session
        $sessionToken = $this->session->create($userId, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
        
        return $this->successResponse([
            'user_id' => $userId,
            'session_token' => $sessionToken,
            'message' => 'Registration successful'
        ]);
    }
    
    private function login() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['email']) || empty($data['password'])) {
            throw new Exception('Email and password are required');
        }
        
        $user = $this->user->findByEmail($data['email']);
        if (!$user || !password_verify($data['password'], $user['password_hash'])) {
            throw new Exception('Invalid credentials');
        }
        
        if (!$user['is_active']) {
            throw new Exception('Account is deactivated');
        }
        
        // Update last login
        $this->user->updateLastLogin($user['id']);
        
        // Create session
        $sessionToken = $this->session->create($user['id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
        
        return $this->successResponse([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'session_token' => $sessionToken,
            'is_premium' => $user['is_premium']
        ]);
    }
    
    private function logout() {
        $sessionToken = $this->getSessionToken();
        if ($sessionToken) {
            $this->session->destroy($sessionToken);
        }
        
        return $this->successResponse(['message' => 'Logged out successfully']);
    }
    
    private function getProfile() {
        $user = $this->getCurrentUser();
        if (!$user) {
            throw new Exception('Authentication required');
        }
        
        // Remove sensitive data
        unset($user['password_hash']);
        
        return $this->successResponse($user);
    }
    
    private function updateProfile() {
        $user = $this->getCurrentUser();
        if (!$user) {
            throw new Exception('Authentication required');
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $allowedFields = ['first_name', 'last_name', 'email'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (empty($updateData)) {
            throw new Exception('No valid fields to update');
        }
        
        // Check if email is being changed and if it's already taken
        if (isset($updateData['email']) && $updateData['email'] !== $user['email']) {
            if (!filter_var($updateData['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Invalid email format');
            }
            
            if ($this->user->findByEmail($updateData['email'])) {
                throw new Exception('Email already taken');
            }
        }
        
        $this->user->update($user['id'], $updateData);
        
        return $this->successResponse(['message' => 'Profile updated successfully']);
    }
    
    private function updatePassword() {
        $user = $this->getCurrentUser();
        if (!$user) {
            throw new Exception('Authentication required');
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['current_password']) || empty($data['new_password'])) {
            throw new Exception('Current password and new password are required');
        }
        
        if (!password_verify($data['current_password'], $user['password_hash'])) {
            throw new Exception('Current password is incorrect');
        }
        
        if (strlen($data['new_password']) < 8) {
            throw new Exception('New password must be at least 8 characters long');
        }
        
        $this->user->updatePassword($user['id'], $data['new_password']);
        
        return $this->successResponse(['message' => 'Password updated successfully']);
    }
    
    private function refreshToken() {
        $sessionToken = $this->getSessionToken();
        if (!$sessionToken) {
            throw new Exception('Session token required');
        }
        
        $session = $this->session->findByToken($sessionToken);
        if (!$session || $session['expires_at'] < date('Y-m-d H:i:s')) {
            throw new Exception('Invalid or expired session');
        }
        
        // Extend session
        $newToken = $this->session->refresh($sessionToken);
        
        return $this->successResponse(['session_token' => $newToken]);
    }
    
    private function verifyToken() {
        $user = $this->getCurrentUser();
        if (!$user) {
            throw new Exception('Invalid session');
        }
        
        return $this->successResponse(['valid' => true, 'user_id' => $user['id']]);
    }
    
    private function getCurrentUser() {
        $sessionToken = $this->getSessionToken();
        if (!$sessionToken) {
            return null;
        }
        
        $session = $this->session->findByToken($sessionToken);
        if (!$session || $session['expires_at'] < date('Y-m-d H:i:s')) {
            return null;
        }
        
        return $this->user->findById($session['user_id']);
    }
    
    private function getSessionToken() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    private function successResponse($data, $code = 200) {
        http_response_code($code);
        return json_encode([
            'success' => true,
            'data' => $data,
            'timestamp' => date('c')
        ]);
    }
    
    private function errorResponse($message, $code = 400) {
        http_response_code($code);
        return json_encode([
            'success' => false,
            'error' => $message,
            'timestamp' => date('c')
        ]);
    }
}

// Handle the request
$api = new AuthAPI();
echo $api->handleRequest();
?>
