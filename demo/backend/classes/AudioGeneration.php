<?php
/**
 * Audio Generation Model Class
 * J3M - AI Textbook to Audio Generator
 */

require_once '../config/database.php';

class AudioGeneration {
    private $conn;
    private $table = 'audio_generations';
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function create($data) {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, message_id, text_content, tts_provider, tts_voice, generation_status) 
                  VALUES (:user_id, :message_id, :text_content, :tts_provider, :tts_voice, :generation_status)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':message_id', $data['message_id'] ?? null);
        $stmt->bindParam(':text_content', $data['text_content']);
        $stmt->bindParam(':tts_provider', $data['tts_provider']);
        $stmt->bindParam(':tts_voice', $data['tts_voice']);
        $stmt->bindParam(':generation_status', $data['generation_status']);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    public function findById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    public function findByUserId($userId, $limit = 50, $offset = 0) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  ORDER BY created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public function getUserHistory($userId, $limit = 20, $offset = 0) {
        $query = "SELECT id, text_content, audio_file_path, audio_duration, tts_provider, tts_voice, 
                         generation_status, error_message, created_at 
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  ORDER BY created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public function getUserHistoryCount($userId) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return $result['total'];
    }
    
    public function update($id, $data) {
        $fields = [];
        $params = [':id' => $id];
        
        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
            $params[":$key"] = $value;
        }
        
        $query = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute($params);
    }
    
    public function updateStatus($id, $status, $errorMessage = null) {
        $query = "UPDATE " . $this->table . " 
                  SET generation_status = :status, error_message = :error_message 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':error_message', $errorMessage);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function getStats($userId = null) {
        $whereClause = $userId ? "WHERE user_id = :user_id" : "";
        $params = $userId ? [':user_id' => $userId] : [];
        
        $query = "SELECT 
                    COUNT(*) as total_generations,
                    COUNT(CASE WHEN generation_status = 'completed' THEN 1 END) as completed_generations,
                    COUNT(CASE WHEN generation_status = 'failed' THEN 1 END) as failed_generations,
                    COUNT(CASE WHEN generation_status = 'pending' THEN 1 END) as pending_generations,
                    COUNT(CASE WHEN generation_status = 'processing' THEN 1 END) as processing_generations,
                    AVG(audio_duration) as avg_duration,
                    SUM(audio_duration) as total_duration
                  FROM " . $this->table . " $whereClause";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetch();
    }
    
    public function getRecentGenerations($limit = 10) {
        $query = "SELECT ag.*, u.username 
                  FROM " . $this->table . " ag 
                  JOIN users u ON ag.user_id = u.id 
                  ORDER BY ag.created_at DESC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public function cleanupOldGenerations($days = 30) {
        $query = "DELETE FROM " . $this->table . " 
                  WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY) 
                  AND generation_status IN ('completed', 'failed')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':days', $days, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    public function getGenerationsByStatus($status, $limit = 100) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE generation_status = :status 
                  ORDER BY created_at ASC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public function getAudioFileInfo($id) {
        $query = "SELECT audio_file_path, audio_duration, generation_status 
                  FROM " . $this->table . " 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $result = $stmt->fetch();
        
        if ($result && $result['generation_status'] === 'completed' && $result['audio_file_path']) {
            $filePath = $result['audio_file_path'];
            
            if (file_exists($filePath)) {
                $result['file_exists'] = true;
                $result['file_size'] = filesize($filePath);
                $result['file_modified'] = filemtime($filePath);
            } else {
                $result['file_exists'] = false;
            }
        }
        
        return $result;
    }
    
    public function getAudioUrl($id) {
        $generation = $this->findById($id);
        
        if (!$generation || $generation['generation_status'] !== 'completed' || !$generation['audio_file_path']) {
            return null;
        }
        
        // In production, you would generate a signed URL or use a CDN
        // For now, we'll return a direct file path
        return '/audio/' . basename($generation['audio_file_path']);
    }
    
    public function searchGenerations($userId, $searchTerm, $limit = 20, $offset = 0) {
        $query = "SELECT id, text_content, audio_file_path, audio_duration, tts_provider, tts_voice, 
                         generation_status, created_at 
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND (text_content LIKE :search OR tts_voice LIKE :search) 
                  ORDER BY created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $searchPattern = "%$searchTerm%";
        $stmt->bindParam(':search', $searchPattern);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
}
?>
