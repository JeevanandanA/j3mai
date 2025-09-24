<?php
/**
 * Session Management Class
 * J3M - AI Textbook to Audio Generator
 */

require_once '../config/database.php';

class Session {
    private $conn;
    private $table = 'sessions';
    private $expirationTime = 24 * 60 * 60; // 24 hours in seconds
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function create($userId, $ipAddress, $userAgent) {
        // Clean up expired sessions for this user
        $this->cleanupExpiredSessions($userId);
        
        $token = $this->generateToken();
        $expiresAt = date('Y-m-d H:i:s', time() + $this->expirationTime);
        
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, session_token, ip_address, user_agent, expires_at) 
                  VALUES (:user_id, :session_token, :ip_address, :user_agent, :expires_at)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':session_token', $token);
        $stmt->bindParam(':ip_address', $ipAddress);
        $stmt->bindParam(':user_agent', $userAgent);
        $stmt->bindParam(':expires_at', $expiresAt);
        
        if ($stmt->execute()) {
            return $token;
        }
        
        return false;
    }
    
    public function findByToken($token) {
        $query = "SELECT s.*, u.username, u.email, u.is_active, u.is_premium 
                  FROM " . $this->table . " s 
                  JOIN users u ON s.user_id = u.id 
                  WHERE s.session_token = :token AND s.expires_at > NOW()";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    public function findByUserId($userId) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id AND expires_at > NOW() 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public function refresh($token) {
        $session = $this->findByToken($token);
        if (!$session) {
            return false;
        }
        
        // Generate new token
        $newToken = $this->generateToken();
        $expiresAt = date('Y-m-d H:i:s', time() + $this->expirationTime);
        
        $query = "UPDATE " . $this->table . " 
                  SET session_token = :new_token, expires_at = :expires_at, created_at = NOW() 
                  WHERE session_token = :old_token";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':new_token', $newToken);
        $stmt->bindParam(':expires_at', $expiresAt);
        $stmt->bindParam(':old_token', $token);
        
        if ($stmt->execute()) {
            return $newToken;
        }
        
        return false;
    }
    
    public function destroy($token) {
        $query = "DELETE FROM " . $this->table . " WHERE session_token = :token";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        
        return $stmt->execute();
    }
    
    public function destroyAllForUser($userId) {
        $query = "DELETE FROM " . $this->table . " WHERE user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        
        return $stmt->execute();
    }
    
    public function cleanupExpiredSessions($userId = null) {
        if ($userId) {
            $query = "DELETE FROM " . $this->table . " 
                      WHERE user_id = :user_id AND expires_at <= NOW()";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $userId);
        } else {
            $query = "DELETE FROM " . $this->table . " WHERE expires_at <= NOW()";
            $stmt = $this->conn->prepare($query);
        }
        
        return $stmt->execute();
    }
    
    public function getActiveSessions($userId) {
        $query = "SELECT session_token, ip_address, user_agent, created_at, expires_at 
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id AND expires_at > NOW() 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public function validateSession($token, $ipAddress = null) {
        $session = $this->findByToken($token);
        
        if (!$session) {
            return false;
        }
        
        // Check if user is still active
        if (!$session['is_active']) {
            $this->destroy($token);
            return false;
        }
        
        // Optional IP validation
        if ($ipAddress && $session['ip_address'] !== $ipAddress) {
            // Log suspicious activity
            $this->logSecurityEvent($session['user_id'], 'IP_MISMATCH', [
                'expected_ip' => $session['ip_address'],
                'actual_ip' => $ipAddress,
                'session_token' => $token
            ]);
            
            // For now, we'll allow it but log it
            // In production, you might want to invalidate the session
        }
        
        return $session;
    }
    
    private function generateToken() {
        return bin2hex(random_bytes(32));
    }
    
    private function logSecurityEvent($userId, $event, $context = []) {
        $query = "INSERT INTO system_logs (user_id, log_level, message, context, ip_address, user_agent) 
                  VALUES (:user_id, 'WARNING', :message, :context, :ip_address, :user_agent)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':message', "Security event: $event");
        $stmt->bindParam(':context', json_encode($context));
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR'] ?? '');
        $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT'] ?? '');
        
        $stmt->execute();
    }
    
    public function getSessionStats() {
        $query = "SELECT 
                    COUNT(*) as total_sessions,
                    COUNT(CASE WHEN expires_at > NOW() THEN 1 END) as active_sessions,
                    COUNT(CASE WHEN created_at > DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 1 END) as sessions_today
                  FROM " . $this->table;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch();
    }
}
?>
