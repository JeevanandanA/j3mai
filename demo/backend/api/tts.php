<?php
/**
 * Text-to-Speech API Endpoints
 * J3M - AI Textbook to Audio Generator
 */

require_once '../config/config.php';
require_once '../classes/User.php';
require_once '../classes/Session.php';
require_once '../classes/TTSService.php';
require_once '../classes/AudioGeneration.php';

class TTSAPI {
    private $user;
    private $session;
    private $ttsService;
    private $audioGeneration;
    
    public function __construct() {
        $this->user = new User();
        $this->session = new Session();
        $this->ttsService = new TTSService();
        $this->audioGeneration = new AudioGeneration();
    }
    
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $action = $_GET['action'] ?? '';
        
        // Check authentication
        $currentUser = $this->getCurrentUser();
        if (!$currentUser) {
            return $this->errorResponse('Authentication required', 401);
        }
        
        try {
            switch ($method) {
                case 'POST':
                    switch ($action) {
                        case 'generate':
                            return $this->generateAudio();
                        case 'batch':
                            return $this->generateBatchAudio();
                        case 'preview':
                            return $this->previewAudio();
                        default:
                            throw new Exception('Invalid action');
                    }
                    break;
                    
                case 'GET':
                    switch ($action) {
                        case 'voices':
                            return $this->getAvailableVoices();
                        case 'status':
                            return $this->getGenerationStatus();
                        case 'history':
                            return $this->getGenerationHistory();
                        default:
                            throw new Exception('Invalid action');
                    }
                    break;
                    
                case 'DELETE':
                    switch ($action) {
                        case 'delete':
                            return $this->deleteAudio();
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
    
    private function generateAudio() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['text'])) {
            throw new Exception('Text content is required');
        }
        
        // Validate text length
        if (strlen($data['text']) > 5000) {
            throw new Exception('Text too long. Maximum 5000 characters allowed.');
        }
        
        // Check rate limiting
        if (!$this->checkRateLimit($currentUser['id'], 'tts_generate')) {
            throw new Exception('Rate limit exceeded. Please try again later.');
        }
        
        $userId = $currentUser['id'];
        $text = trim($data['text']);
        $voice = $data['voice'] ?? 'en-US-Wavenet-D';
        $speed = floatval($data['speed'] ?? 1.0);
        $pitch = floatval($data['pitch'] ?? 1.0);
        
        // Create audio generation record
        $generationId = $this->audioGeneration->create([
            'user_id' => $userId,
            'text_content' => $text,
            'tts_provider' => TTS_PROVIDER,
            'tts_voice' => $voice,
            'generation_status' => 'pending'
        ]);
        
        if (!$generationId) {
            throw new Exception('Failed to create generation record');
        }
        
        // Generate audio asynchronously
        $this->generateAudioAsync($generationId, $text, $voice, $speed, $pitch);
        
        return $this->successResponse([
            'generation_id' => $generationId,
            'status' => 'pending',
            'message' => 'Audio generation started'
        ]);
    }
    
    private function generateBatchAudio() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['texts']) || !is_array($data['texts'])) {
            throw new Exception('Texts array is required');
        }
        
        if (count($data['texts']) > 10) {
            throw new Exception('Maximum 10 texts allowed per batch');
        }
        
        $userId = $currentUser['id'];
        $voice = $data['voice'] ?? 'en-US-Wavenet-D';
        $speed = floatval($data['speed'] ?? 1.0);
        $pitch = floatval($data['pitch'] ?? 1.0);
        
        $generationIds = [];
        
        foreach ($data['texts'] as $index => $text) {
            if (strlen($text) > 5000) {
                throw new Exception("Text at index $index is too long. Maximum 5000 characters allowed.");
            }
            
            $generationId = $this->audioGeneration->create([
                'user_id' => $userId,
                'text_content' => trim($text),
                'tts_provider' => TTS_PROVIDER,
                'tts_voice' => $voice,
                'generation_status' => 'pending'
            ]);
            
            if ($generationId) {
                $generationIds[] = $generationId;
                $this->generateAudioAsync($generationId, trim($text), $voice, $speed, $pitch);
            }
        }
        
        return $this->successResponse([
            'generation_ids' => $generationIds,
            'status' => 'pending',
            'message' => 'Batch audio generation started'
        ]);
    }
    
    private function previewAudio() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['text'])) {
            throw new Exception('Text content is required');
        }
        
        if (strlen($data['text']) > 500) {
            throw new Exception('Preview text too long. Maximum 500 characters allowed.');
        }
        
        $text = trim($data['text']);
        $voice = $data['voice'] ?? 'en-US-Wavenet-D';
        $speed = floatval($data['speed'] ?? 1.0);
        $pitch = floatval($data['pitch'] ?? 1.0);
        
        try {
            $audioData = $this->ttsService->generateAudio($text, $voice, $speed, $pitch);
            
            return $this->successResponse([
                'audio_url' => $this->createTemporaryAudioUrl($audioData),
                'duration' => $this->getAudioDuration($audioData),
                'message' => 'Preview generated successfully'
            ]);
        } catch (Exception $e) {
            throw new Exception('Failed to generate preview: ' . $e->getMessage());
        }
    }
    
    private function getAvailableVoices() {
        $voices = $this->ttsService->getAvailableVoices();
        
        return $this->successResponse($voices);
    }
    
    private function getGenerationStatus() {
        $generationId = $_GET['id'] ?? '';
        
        if (empty($generationId)) {
            throw new Exception('Generation ID is required');
        }
        
        $generation = $this->audioGeneration->findById($generationId);
        
        if (!$generation || $generation['user_id'] != $currentUser['id']) {
            throw new Exception('Generation not found');
        }
        
        return $this->successResponse($generation);
    }
    
    private function getGenerationHistory() {
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        $offset = ($page - 1) * $limit;
        
        $history = $this->audioGeneration->getUserHistory($currentUser['id'], $limit, $offset);
        $total = $this->audioGeneration->getUserHistoryCount($currentUser['id']);
        
        return $this->successResponse([
            'history' => $history,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }
    
    private function deleteAudio() {
        $generationId = $_GET['id'] ?? '';
        
        if (empty($generationId)) {
            throw new Exception('Generation ID is required');
        }
        
        $generation = $this->audioGeneration->findById($generationId);
        
        if (!$generation || $generation['user_id'] != $currentUser['id']) {
            throw new Exception('Generation not found');
        }
        
        // Delete audio file if it exists
        if ($generation['audio_file_path'] && file_exists($generation['audio_file_path'])) {
            unlink($generation['audio_file_path']);
        }
        
        // Delete database record
        $this->audioGeneration->delete($generationId);
        
        return $this->successResponse(['message' => 'Audio deleted successfully']);
    }
    
    private function generateAudioAsync($generationId, $text, $voice, $speed, $pitch) {
        // In a production environment, you would use a job queue like Redis or RabbitMQ
        // For now, we'll simulate async processing
        
        // Update status to processing
        $this->audioGeneration->updateStatus($generationId, 'processing');
        
        // Simulate processing time
        sleep(2);
        
        try {
            $audioData = $this->ttsService->generateAudio($text, $voice, $speed, $pitch);
            
            // Save audio file
            $filename = 'audio_' . $generationId . '_' . time() . '.wav';
            $filepath = AUDIO_DIR . $filename;
            
            file_put_contents($filepath, $audioData);
            
            // Update generation record
            $this->audioGeneration->update($generationId, [
                'audio_file_path' => $filepath,
                'audio_duration' => $this->getAudioDuration($audioData),
                'generation_status' => 'completed'
            ]);
            
        } catch (Exception $e) {
            $this->audioGeneration->update($generationId, [
                'generation_status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
        }
    }
    
    private function createTemporaryAudioUrl($audioData) {
        $tempFile = tempnam(sys_get_temp_dir(), 'j3m_preview_');
        file_put_contents($tempFile, $audioData);
        
        // In production, you would upload to a CDN or cloud storage
        // For now, we'll return a data URL
        $mimeType = 'audio/wav';
        $base64 = base64_encode($audioData);
        return "data:$mimeType;base64,$base64";
    }
    
    private function getAudioDuration($audioData) {
        // Simple estimation based on text length
        // In production, you would use a proper audio analysis library
        return strlen($audioData) / 1000; // Rough estimate
    }
    
    private function checkRateLimit($userId, $endpoint) {
        // Simple rate limiting implementation
        // In production, use Redis or a more sophisticated solution
        
        $query = "SELECT COUNT(*) as count FROM rate_limits 
                  WHERE user_id = :user_id AND endpoint = :endpoint 
                  AND window_start > DATE_SUB(NOW(), INTERVAL 1 HOUR)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':endpoint', $endpoint);
        $stmt->execute();
        
        $result = $stmt->fetch();
        $requestCount = $result['count'];
        
        if ($requestCount >= RATE_LIMIT_REQUESTS) {
            return false;
        }
        
        // Record this request
        $this->recordRateLimit($userId, $endpoint);
        
        return true;
    }
    
    private function recordRateLimit($userId, $endpoint) {
        $query = "INSERT INTO rate_limits (user_id, endpoint, ip_address) 
                  VALUES (:user_id, :endpoint, :ip_address)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':endpoint', $endpoint);
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR'] ?? '');
        
        $stmt->execute();
    }
    
    private function getCurrentUser() {
        $sessionToken = $this->getSessionToken();
        if (!$sessionToken) {
            return null;
        }
        
        return $this->session->validateSession($sessionToken, $_SERVER['REMOTE_ADDR'] ?? '');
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
$api = new TTSAPI();
echo $api->handleRequest();
?>
