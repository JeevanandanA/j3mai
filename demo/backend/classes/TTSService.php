<?php
/**
 * Text-to-Speech Service Class
 * J3M - AI Textbook to Audio Generator
 */

class TTSService {
    private $provider;
    private $apiKey;
    
    public function __construct() {
        $this->provider = TTS_PROVIDER;
        $this->apiKey = GOOGLE_TTS_API_KEY;
    }
    
    public function generateAudio($text, $voice = 'en-US-Wavenet-D', $speed = 1.0, $pitch = 1.0) {
        switch ($this->provider) {
            case 'google':
                return $this->generateWithGoogle($text, $voice, $speed, $pitch);
            case 'azure':
                return $this->generateWithAzure($text, $voice, $speed, $pitch);
            case 'amazon':
                return $this->generateWithAmazon($text, $voice, $speed, $pitch);
            default:
                throw new Exception('Unsupported TTS provider');
        }
    }
    
    private function generateWithGoogle($text, $voice, $speed, $pitch) {
        $url = 'https://texttospeech.googleapis.com/v1/text:synthesize?key=' . $this->apiKey;
        
        $data = [
            'input' => [
                'text' => $text
            ],
            'voice' => [
                'languageCode' => substr($voice, 0, 5),
                'name' => $voice,
                'ssmlGender' => $this->getGenderFromVoice($voice)
            ],
            'audioConfig' => [
                'audioEncoding' => 'LINEAR16',
                'speakingRate' => $speed,
                'pitch' => $pitch,
                'volumeGainDb' => 0.0
            ]
        ];
        
        $response = $this->makeHttpRequest($url, 'POST', json_encode($data));
        
        if (!$response) {
            throw new Exception('Failed to connect to Google TTS API');
        }
        
        $result = json_decode($response, true);
        
        if (isset($result['error'])) {
            throw new Exception('Google TTS API error: ' . $result['error']['message']);
        }
        
        if (!isset($result['audioContent'])) {
            throw new Exception('No audio content received from Google TTS API');
        }
        
        return base64_decode($result['audioContent']);
    }
    
    private function generateWithAzure($text, $voice, $speed, $pitch) {
        // Azure Speech Service implementation
        // This would require Azure Speech SDK or REST API calls
        throw new Exception('Azure TTS not implemented yet');
    }
    
    private function generateWithAmazon($text, $voice, $speed, $pitch) {
        // Amazon Polly implementation
        // This would require AWS SDK
        throw new Exception('Amazon Polly TTS not implemented yet');
    }
    
    public function getAvailableVoices() {
        switch ($this->provider) {
            case 'google':
                return $this->getGoogleVoices();
            case 'azure':
                return $this->getAzureVoices();
            case 'amazon':
                return $this->getAmazonVoices();
            default:
                return $this->getDefaultVoices();
        }
    }
    
    private function getGoogleVoices() {
        $url = 'https://texttospeech.googleapis.com/v1/voices?key=' . $this->apiKey;
        
        $response = $this->makeHttpRequest($url, 'GET');
        
        if (!$response) {
            return $this->getDefaultVoices();
        }
        
        $result = json_decode($response, true);
        
        if (isset($result['error'])) {
            return $this->getDefaultVoices();
        }
        
        $voices = [];
        foreach ($result['voices'] as $voice) {
            $voices[] = [
                'name' => $voice['name'],
                'language' => $voice['languageCodes'][0],
                'gender' => $voice['ssmlGender'],
                'provider' => 'google'
            ];
        }
        
        return $voices;
    }
    
    private function getAzureVoices() {
        // Azure voices implementation
        return $this->getDefaultVoices();
    }
    
    private function getAmazonVoices() {
        // Amazon Polly voices implementation
        return $this->getDefaultVoices();
    }
    
    private function getDefaultVoices() {
        return [
            [
                'name' => 'en-US-Wavenet-A',
                'language' => 'en-US',
                'gender' => 'MALE',
                'provider' => 'google'
            ],
            [
                'name' => 'en-US-Wavenet-B',
                'language' => 'en-US',
                'gender' => 'MALE',
                'provider' => 'google'
            ],
            [
                'name' => 'en-US-Wavenet-C',
                'language' => 'en-US',
                'gender' => 'FEMALE',
                'provider' => 'google'
            ],
            [
                'name' => 'en-US-Wavenet-D',
                'language' => 'en-US',
                'gender' => 'MALE',
                'provider' => 'google'
            ],
            [
                'name' => 'en-US-Wavenet-E',
                'language' => 'en-US',
                'gender' => 'FEMALE',
                'provider' => 'google'
            ],
            [
                'name' => 'en-US-Wavenet-F',
                'language' => 'en-US',
                'gender' => 'FEMALE',
                'provider' => 'google'
            ]
        ];
    }
    
    private function getGenderFromVoice($voice) {
        // Simple gender detection based on voice name
        if (strpos($voice, 'A') !== false || strpos($voice, 'B') !== false || strpos($voice, 'D') !== false) {
            return 'MALE';
        } else {
            return 'FEMALE';
        }
    }
    
    private function makeHttpRequest($url, $method = 'GET', $data = null) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'User-Agent: J3M-Audio-Generator/1.0'
            ]
        ]);
        
        if ($method === 'POST' && $data) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            error_log("cURL error: $error");
            return false;
        }
        
        if ($httpCode >= 400) {
            error_log("HTTP error: $httpCode - $response");
            return false;
        }
        
        return $response;
    }
    
    public function validateText($text) {
        // Basic text validation
        if (empty(trim($text))) {
            throw new Exception('Text cannot be empty');
        }
        
        if (strlen($text) > 5000) {
            throw new Exception('Text too long. Maximum 5000 characters allowed.');
        }
        
        // Check for potentially problematic characters
        $problematicChars = ['<', '>', '&', '"', "'"];
        foreach ($problematicChars as $char) {
            if (strpos($text, $char) !== false) {
                // Escape or remove problematic characters
                $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
                break;
            }
        }
        
        return $text;
    }
    
    public function estimateDuration($text, $speed = 1.0) {
        // Rough estimation: average speaking rate is about 150 words per minute
        $wordCount = str_word_count($text);
        $minutes = $wordCount / (150 * $speed);
        return round($minutes * 60); // Return seconds
    }
    
    public function splitText($text, $maxLength = 5000) {
        // Split long text into chunks for processing
        if (strlen($text) <= $maxLength) {
            return [$text];
        }
        
        $chunks = [];
        $sentences = preg_split('/(?<=[.!?])\s+/', $text);
        $currentChunk = '';
        
        foreach ($sentences as $sentence) {
            if (strlen($currentChunk . $sentence) <= $maxLength) {
                $currentChunk .= $sentence . ' ';
            } else {
                if (!empty($currentChunk)) {
                    $chunks[] = trim($currentChunk);
                }
                $currentChunk = $sentence . ' ';
            }
        }
        
        if (!empty($currentChunk)) {
            $chunks[] = trim($currentChunk);
        }
        
        return $chunks;
    }
}
?>
