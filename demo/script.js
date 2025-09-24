// J3M AI Chatbot - Main JavaScript File
// Handles theme switching, chat functionality, and UI interactions

class J3MChatbot {
    constructor() {
        this.currentTheme = localStorage.getItem('theme') || 'light';
        this.chatHistory = [];
        this.isProcessing = false;
        this.currentUtterance = null;
        this.isSpeaking = false;
        this.isPaused = false;
        
        this.initializeElements();
        this.setupEventListeners();
        this.applyTheme();
        this.loadChatHistory();
    }

    // Initialize DOM elements
    initializeElements() {
        this.themeToggle = document.getElementById('themeToggle');
        this.chatInput = document.getElementById('chatInput');
        this.sendBtn = document.getElementById('sendBtn');
        this.micBtn = document.getElementById('micBtn');
        this.fileBtn = document.getElementById('fileBtn');
        this.settingsBtn = document.getElementById('settingsBtn');
        this.fabBtn = document.getElementById('fabBtn');
        this.chatWindow = document.getElementById('chatWindow');
        this.themeIcon = this.themeToggle.querySelector('i');
        this.uploadArea = document.getElementById('uploadArea');
        this.pdfInput = document.getElementById('pdfInput');
        this.uploadStatus = document.getElementById('uploadStatus');
        this.statusText = document.getElementById('statusText');
        
        // Voice options
        this.voiceSelect = document.getElementById('voiceSelect');
        this.speedSlider = document.getElementById('speedSlider');
        this.pitchSlider = document.getElementById('pitchSlider');
        this.speedValue = document.getElementById('speedValue');
        this.pitchValue = document.getElementById('pitchValue');
        this.voiceOptions = document.querySelector('.voice-options');
        
        // Modal elements
        this.settingsModal = document.getElementById('settingsModal');
        this.progressModal = document.getElementById('progressModal');
        this.modalVoiceSelect = document.getElementById('modalVoiceSelect');
        this.modalSpeedSlider = document.getElementById('modalSpeedSlider');
        this.modalPitchSlider = document.getElementById('modalPitchSlider');
        this.modalSpeedValue = document.getElementById('modalSpeedValue');
        this.modalPitchValue = document.getElementById('modalPitchValue');
        this.autoPlayCheckbox = document.getElementById('autoPlayCheckbox');
        this.darkModeCheckbox = document.getElementById('darkModeCheckbox');
        this.progressFill = document.getElementById('progressFill');
        this.progressText = document.getElementById('progressText');
    }

    // Setup event listeners
    setupEventListeners() {
        // Theme toggle
        this.themeToggle.addEventListener('click', () => this.toggleTheme());
        
        // Send message
        this.sendBtn.addEventListener('click', () => this.sendMessage());
        
        // Enter key to send
        this.chatInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.sendMessage();
            }
        });
        
        // Input validation
        this.chatInput.addEventListener('input', () => this.validateInput());
        
        // Microphone button (placeholder for future voice input)
        this.micBtn.addEventListener('click', () => this.handleVoiceInput());
        
        // Auto-resize textarea
        this.chatInput.addEventListener('input', () => this.autoResizeTextarea());
        
        // PDF upload functionality (drag/drop removed; keep file chooser)
        this.setupPDFUpload();

        // File choose triggers hidden pdf input
        if (this.fileBtn) {
            this.fileBtn.addEventListener('click', () => {
                if (this.pdfInput) this.pdfInput.click();
            });
        }
        
        // Settings button
        if (this.settingsBtn) {
            this.settingsBtn.addEventListener('click', () => this.showSettings());
        }
        
        // FAB button
        if (this.fabBtn) {
            this.fabBtn.addEventListener('click', () => this.showFabMenu());
        }
        
        // Voice options sliders
        if (this.speedSlider) {
            this.speedSlider.addEventListener('input', (e) => {
                this.speedValue.textContent = e.target.value;
            });
        }
        
        if (this.pitchSlider) {
            this.pitchSlider.addEventListener('input', (e) => {
                this.pitchValue.textContent = e.target.value;
            });
        }
        
        // Modal sliders
        if (this.modalSpeedSlider) {
            this.modalSpeedSlider.addEventListener('input', (e) => {
                this.modalSpeedValue.textContent = e.target.value;
            });
        }
        
        if (this.modalPitchSlider) {
            this.modalPitchSlider.addEventListener('input', (e) => {
                this.modalPitchValue.textContent = e.target.value;
            });
        }
        
        // Load settings
        this.loadSettings();
    }

    // Theme management
    toggleTheme() {
        this.currentTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme();
        localStorage.setItem('theme', this.currentTheme);
    }

    applyTheme() {
        document.documentElement.setAttribute('data-theme', this.currentTheme);
        
        // Update theme icon
        if (this.currentTheme === 'dark') {
            this.themeIcon.className = 'fas fa-sun';
            this.themeToggle.title = 'Switch to Light Mode';
        } else {
            this.themeIcon.className = 'fas fa-moon';
            this.themeToggle.title = 'Switch to Dark Mode';
        }
    }

    // Chat functionality
    sendMessage() {
        const message = this.chatInput.value.trim();
        if (!message || this.isProcessing) return;

        // Add user message to chat
        this.addMessage(message, 'user');
        
        // Clear input and reset size
        this.chatInput.value = '';
        this.autoResizeTextarea();
        
        // Simulate AI processing
        this.simulateAIResponse(message);
    }

    addMessage(content, sender, timestamp = null) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${sender}-message`;
        messageDiv.dataset.text = content;
        
        const currentTime = timestamp || this.getCurrentTime();
        
        let messageHTML = '';
        
        if (sender === 'user') {
            messageHTML = `
                <div class="message-content">
                    <p>${this.escapeHtml(content)}</p>
                </div>
                <div class="message-timestamp">${currentTime}</div>
            `;
        } else {
            // Bot message with TTS controls and audio player + download option
            messageHTML = `
                <div class="message-content">
                    <p>${this.escapeHtml(content)}</p>
                    <div class="message-actions">
                        <button class="tts-speak-btn" onclick="chatbot.speakFromMessage(this)">
                            <i class="fas fa-headphones"></i> Speak
                        </button>
                        <button class="tts-pause-btn" onclick="chatbot.pauseSpeech()" disabled>
                            <i class="fas fa-pause"></i> Pause
                        </button>
                        <button class="tts-stop-btn" onclick="chatbot.stopSpeech()" disabled>
                            <i class="fas fa-stop"></i> Stop
                        </button>
                        <button class="play-audio-btn" onclick="chatbot.generateAudioForPlayer(this)">
                            <i class="fas fa-music"></i> Generate Player
                        </button>
                        <button class="download-audio-btn" onclick="chatbot.generateAndDownloadAudio(this.closest('.message').dataset.text)">
                            <i class="fas fa-download"></i> Download WAV
                        </button>
                    </div>
                    <audio class="bot-audio-player" controls style="display:none;width:100%;margin-top:0.5rem"></audio>
                </div>
                <div class="message-timestamp">${currentTime}</div>
            `;
        }
        
        messageDiv.innerHTML = messageHTML;
        this.chatWindow.appendChild(messageDiv);
        
        // Scroll to bottom
        this.scrollToBottom();
        
        // Add to chat history
        this.chatHistory.push({
            content,
            sender,
            timestamp: currentTime
        });
        
        // Save to localStorage
        this.saveChatHistory();
    }

    // Simulate AI response
    simulateAIResponse(userMessage) {
        this.isProcessing = true;
        
        // Show typing indicator
        const typingDiv = document.createElement('div');
        typingDiv.className = 'message bot-message typing-indicator';
        typingDiv.innerHTML = `
            <div class="message-content">
                <div class="typing-dots">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        `;
        this.chatWindow.appendChild(typingDiv);
        this.scrollToBottom();
        
        // Simulate processing time
        setTimeout(() => {
            // Remove typing indicator
            this.chatWindow.removeChild(typingDiv);
            
            // Generate AI response
            const aiResponse = this.generateAIResponse(userMessage);
            this.addMessage(aiResponse, 'bot');
            
            this.isProcessing = false;
        }, 1500 + Math.random() * 1000); // Random delay between 1.5-2.5 seconds
    }

    // Generate mock AI responses
    generateAIResponse(userMessage) {
        const responses = [
            `I've processed your textbook content: "${userMessage.substring(0, 50)}${userMessage.length > 50 ? '...' : ''}". Here's your audio version ready to play!`,
            
            `Perfect! I've converted your text into high-quality audio. The content has been processed and optimized for clear pronunciation and natural pacing.`,
            
            `Your textbook content has been successfully converted to audio format. I've maintained the original structure while ensuring optimal listening experience.`,
            
            `Audio generation complete! I've processed "${userMessage.substring(0, 30)}${userMessage.length > 30 ? '...' : ''}" and created a natural-sounding narration.`,
            
            `Great! I've transformed your text into audio with proper emphasis on key concepts and clear articulation. Ready for playback!`
        ];
        
        return responses[Math.floor(Math.random() * responses.length)];
    }

    // Audio functionality
    // Browser TTS (real playback)
    speakFromMessage(triggerBtn) {
        const messageEl = triggerBtn.closest('.message');
        if (!messageEl) return;
        const text = messageEl.dataset.text || messageEl.innerText;

        // Stop any current speech
        this.stopSpeech();

        const utterance = new SpeechSynthesisUtterance(text);
        utterance.rate = 1.0; // speed
        utterance.pitch = 1.0; // pitch
        utterance.volume = 1.0; // volume

        utterance.onstart = () => {
            this.isSpeaking = true;
            this.isPaused = false;
            this.currentUtterance = utterance;
            this.updateTtsButtons(true, false);
        };
        utterance.onend = () => {
            this.isSpeaking = false;
            this.isPaused = false;
            this.currentUtterance = null;
            this.updateTtsButtons(false, true);
        };
        utterance.onerror = () => {
            this.isSpeaking = false;
            this.isPaused = false;
            this.currentUtterance = null;
            this.updateTtsButtons(false, true);
            this.showNotification('Speech synthesis failed on this device/browser.', 'error');
        };

        window.speechSynthesis.speak(utterance);
    }

    pauseSpeech() {
        if (!this.isSpeaking) return;
        if (!this.isPaused) {
            window.speechSynthesis.pause();
            this.isPaused = true;
            this.updateTtsButtons(true, false, true);
        } else {
            window.speechSynthesis.resume();
            this.isPaused = false;
            this.updateTtsButtons(true, false, false);
        }
    }

    stopSpeech() {
        if (window.speechSynthesis.speaking || window.speechSynthesis.pending) {
            window.speechSynthesis.cancel();
        }
        this.isSpeaking = false;
        this.isPaused = false;
        this.currentUtterance = null;
        this.updateTtsButtons(false, true);
    }

    updateTtsButtons(isSpeaking, resetAll = false, isPaused = false) {
        document.querySelectorAll('.tts-pause-btn').forEach(btn => {
            btn.disabled = !isSpeaking;
            btn.innerHTML = isPaused ? '<i class="fas fa-play"></i> Resume' : '<i class="fas fa-pause"></i> Pause';
        });
        document.querySelectorAll('.tts-stop-btn').forEach(btn => {
            btn.disabled = !isSpeaking;
        });
        if (resetAll) {
            document.querySelectorAll('.tts-pause-btn').forEach(btn => btn.innerHTML = '<i class="fas fa-pause"></i> Pause');
        }
    }

    // Generate audio buffer and attach to HTML5 audio player
    async generateAudioForPlayer(triggerBtn) {
        const messageEl = triggerBtn.closest('.message');
        const text = messageEl ? (messageEl.dataset.text || messageEl.innerText) : '';
        if (!text) return;
        try {
            this.showNotification('Generating audio player...', 'info');
            const blob = await this.generateAudioBlob(text);
            const url = URL.createObjectURL(blob);
            const audio = messageEl.querySelector('.bot-audio-player');
            if (audio) {
                audio.src = url;
                audio.style.display = 'block';
                audio.play().catch(() => {/* ignore autoplay block */});
            }
            this.showNotification('Audio ready to play.', 'success');
        } catch (e) {
            console.error(e);
            this.showNotification('Failed to create audio player.', 'error');
        }
    }

    // Voice input handling (placeholder)
    handleVoiceInput() {
        // Show feedback
        const originalIcon = this.micBtn.innerHTML;
        this.micBtn.innerHTML = '<i class="fas fa-microphone-slash"></i>';
        this.micBtn.style.color = '#ef4444';
        
        // Show notification
        this.showNotification('Voice input feature coming soon!', 'info');
        
        // Reset after delay
        setTimeout(() => {
            this.micBtn.innerHTML = originalIcon;
            this.micBtn.style.color = '';
        }, 2000);
    }

    // Utility functions
    validateInput() {
        const message = this.chatInput.value.trim();
        this.sendBtn.disabled = !message || this.isProcessing;
        
        // Update send button appearance
        if (this.sendBtn.disabled) {
            this.sendBtn.style.opacity = '0.6';
            this.sendBtn.style.cursor = 'not-allowed';
        } else {
            this.sendBtn.style.opacity = '1';
            this.sendBtn.style.cursor = 'pointer';
        }
    }

    autoResizeTextarea() {
        this.chatInput.style.height = 'auto';
        this.chatInput.style.height = Math.min(this.chatInput.scrollHeight, 120) + 'px';
    }

    scrollToBottom() {
        this.chatWindow.scrollTop = this.chatWindow.scrollHeight;
    }

    getCurrentTime() {
        const now = new Date();
        const hours = now.getHours().toString().padStart(2, '0');
        const minutes = now.getMinutes().toString().padStart(2, '0');
        return `${hours}:${minutes}`;
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Chat history management
    saveChatHistory() {
        localStorage.setItem('j3m_chat_history', JSON.stringify(this.chatHistory));
    }

    loadChatHistory() {
        const saved = localStorage.getItem('j3m_chat_history');
        if (saved) {
            try {
                this.chatHistory = JSON.parse(saved);
                // Optionally restore chat history on page load
                // this.restoreChatHistory();
            } catch (e) {
                console.error('Error loading chat history:', e);
                this.chatHistory = [];
            }
        }
    }

    // Notification system
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getNotificationIcon(type)}"></i>
                <span>${message}</span>
            </div>
        `;
        
        // Add styles
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 1rem;
            box-shadow: var(--shadow-lg);
            z-index: 10000;
            animation: slideInRight 0.3s ease-out;
            max-width: 300px;
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 3 seconds
        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease-out';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }

    getNotificationIcon(type) {
        const icons = {
            'info': 'info-circle',
            'success': 'check-circle',
            'warning': 'exclamation-triangle',
            'error': 'times-circle'
        };
        return icons[type] || 'info-circle';
    }

    // Clear chat functionality
    clearChat() {
        if (confirm('Are you sure you want to clear the chat history?')) {
            this.chatWindow.innerHTML = '';
            this.chatHistory = [];
            localStorage.removeItem('j3m_chat_history');
            
            // Add welcome message back
            this.addMessage(
                "Hello! I'm J3M, your AI assistant for converting textbook content to audio. You can upload a PDF file above, or simply paste or type your textbook text below, and I'll generate high-quality audio for you. All generated audio can be downloaded as WAV files!",
                'bot'
            );
        }
    }

    // PDF Upload functionality
    setupPDFUpload() {
        // File input change event
        this.pdfInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file && file.type === 'application/pdf') {
                this.processPDF(file);
            } else if (file) {
                this.showNotification('Please select a valid PDF file.', 'error');
            }
        });

        // Drag & drop UI removed; guard if DOM not present
        if (this.uploadArea) {
            this.uploadArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                this.uploadArea.classList.add('drag-over');
            });
            this.uploadArea.addEventListener('dragleave', () => {
                this.uploadArea.classList.remove('drag-over');
            });
            this.uploadArea.addEventListener('drop', (e) => {
                e.preventDefault();
                this.uploadArea.classList.remove('drag-over');
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    const file = files[0];
                    if (file.type === 'application/pdf') {
                        this.processPDF(file);
                    } else {
                        this.showNotification('Please drop a valid PDF file.', 'error');
                    }
                }
            });
        }

        // Click to upload
        if (this.uploadArea) {
            this.uploadArea.addEventListener('click', () => {
                if (this.pdfInput) this.pdfInput.click();
            });
        }
    }

    async processPDF(file) {
        try {
            this.showUploadStatus('Reading PDF file...');
            
            // Read file as ArrayBuffer
            const arrayBuffer = await this.readFileAsArrayBuffer(file);
            
            this.showUploadStatus('Extracting text from PDF...');
            
            // Extract text using PDF.js
            const text = await this.extractTextFromPDF(arrayBuffer);
            
            if (text && text.trim().length > 0) {
                this.showUploadStatus('Text extracted successfully!');
                
                // Show success message
                setTimeout(() => {
                    this.hideUploadStatus();
                    this.showNotification(`PDF processed successfully! Extracted ${text.length} characters.`, 'success');
                    
                    // Auto-fill the chat input with extracted text
                    this.chatInput.value = text.substring(0, 1000) + (text.length > 1000 ? '...' : '');
                    this.autoResizeTextarea();
                    this.validateInput();
                    
                    // Add user message showing PDF was processed
                    this.addMessage(`📄 PDF uploaded: ${file.name} (${text.length} characters extracted)`, 'user');
                    
                    // Automatically convert PDF to audio
                    this.convertPDFToAudio(text, file.name);
                }, 1000);
            } else {
                throw new Error('No text content found in PDF');
            }
        } catch (error) {
            console.error('Error processing PDF:', error);
            this.hideUploadStatus();
            this.showNotification('Failed to process PDF. Please try again or check if the PDF contains text.', 'error');
        }
    }

    readFileAsArrayBuffer(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsArrayBuffer(file);
        });
    }

    async extractTextFromPDF(arrayBuffer) {
        try {
            // Set up PDF.js worker
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            
            // Load PDF document
            const loadingTask = pdfjsLib.getDocument({ data: arrayBuffer });
            const pdf = await loadingTask.promise;
            
            let fullText = '';
            
            // Extract text from each page
            for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
                const page = await pdf.getPage(pageNum);
                const textContent = await page.getTextContent();
                
                // Combine text items
                const pageText = textContent.items
                    .map(item => item.str)
                    .join(' ');
                
                fullText += pageText + '\n';
                
                // Update status for long PDFs
                if (pageNum % 5 === 0) {
                    this.showUploadStatus(`Processing page ${pageNum} of ${pdf.numPages}...`);
                }
            }
            
            return fullText.trim();
        } catch (error) {
            throw new Error(`PDF processing failed: ${error.message}`);
        }
    }

    showUploadStatus(message) {
        if (this.statusText && this.uploadStatus) {
            this.statusText.textContent = message;
            this.uploadStatus.style.display = 'block';
        } else {
            this.showNotification(message, 'info');
        }
        if (this.uploadArea) {
            this.uploadArea.style.display = 'none';
        }
    }

    hideUploadStatus() {
        if (this.uploadStatus) {
            this.uploadStatus.style.display = 'none';
        }
        if (this.uploadArea) {
            this.uploadArea.style.display = 'block';
        }
    }

    // PDF to Audio conversion
    async convertPDFToAudio(text, fileName) {
        try {
            // Show processing status
            this.showNotification('Converting PDF to audio...', 'info');
            
            // Simulate audio generation process
            await this.simulateAudioGeneration(text);
            
            // Generate audio file and provide download
            const audioBlob = await this.generateAudioBlob(text);
            const downloadUrl = URL.createObjectURL(audioBlob);
            
            // Add bot message with audio download
            const audioMessage = `🎵 Audio generated from "${fileName}"! Your textbook has been converted to high-quality audio with natural pronunciation and clear articulation.`;
            this.addMessage(audioMessage, 'bot');
            
            // Add download button to the last bot message
            const lastBotMessage = this.chatWindow.querySelector('.bot-message:last-child .message-actions');
            if (lastBotMessage) {
                const downloadBtn = document.createElement('button');
                downloadBtn.className = 'download-audio-btn';
                downloadBtn.innerHTML = '<i class="fas fa-download"></i> Download Audio';
                downloadBtn.onclick = () => this.downloadAudio(downloadUrl, fileName);
                lastBotMessage.appendChild(downloadBtn);
            }
            
            this.showNotification('Audio generation complete! You can now download your audio file.', 'success');
            
        } catch (error) {
            console.error('Error converting PDF to audio:', error);
            this.showNotification('Failed to generate audio. Please try again.', 'error');
        }
    }

    // Simulate audio generation process
    async simulateAudioGeneration(text) {
        return new Promise((resolve) => {
            const steps = [
                'Analyzing text structure...',
                'Processing pronunciation...',
                'Generating natural speech...',
                'Optimizing audio quality...',
                'Finalizing audio file...'
            ];
            
            let currentStep = 0;
            const interval = setInterval(() => {
                if (currentStep < steps.length) {
                    this.showNotification(steps[currentStep], 'info');
                    currentStep++;
                } else {
                    clearInterval(interval);
                    resolve();
                }
            }, 800);
        });
    }

    // Generate audio blob (simulated)
    async generateAudioBlob(text) {
        // This is a simulation - in a real app, you'd use a TTS API
        // For now, we'll create a mock audio file
        
        // Create a simple audio waveform (sine wave) as a placeholder
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const sampleRate = 44100;
        const duration = Math.min(text.length * 0.1, 30); // Max 30 seconds
        const samples = Math.floor(sampleRate * duration);
        
        const audioBuffer = audioContext.createBuffer(1, samples, sampleRate);
        const channelData = audioBuffer.getChannelData(0);
        
        // Generate a simple tone
        for (let i = 0; i < samples; i++) {
            const t = i / sampleRate;
            channelData[i] = Math.sin(2 * Math.PI * 440 * t) * 0.3; // 440 Hz tone
        }
        
        // Convert to WAV format
        const wavBlob = this.audioBufferToWav(audioBuffer);
        return wavBlob;
    }

    // Convert AudioBuffer to WAV format
    audioBufferToWav(buffer) {
        const length = buffer.length;
        const numberOfChannels = buffer.numberOfChannels;
        const sampleRate = buffer.sampleRate;
        const arrayBuffer = new ArrayBuffer(44 + length * numberOfChannels * 2);
        const view = new DataView(arrayBuffer);
        
        // WAV header
        const writeString = (offset, string) => {
            for (let i = 0; i < string.length; i++) {
                view.setUint8(offset + i, string.charCodeAt(i));
            }
        };
        
        writeString(0, 'RIFF');
        view.setUint32(4, 36 + length * numberOfChannels * 2, true);
        writeString(8, 'WAVE');
        writeString(12, 'fmt ');
        view.setUint32(16, 16, true);
        view.setUint16(20, 1, true);
        view.setUint16(22, numberOfChannels, true);
        view.setUint32(24, sampleRate, true);
        view.setUint32(28, sampleRate * numberOfChannels * 2, true);
        view.setUint16(32, numberOfChannels * 2, true);
        view.setUint16(34, 16, true);
        writeString(36, 'data');
        view.setUint32(40, length * numberOfChannels * 2, true);
        
        // Convert audio data
        let offset = 44;
        for (let i = 0; i < length; i++) {
            for (let channel = 0; channel < numberOfChannels; channel++) {
                const sample = Math.max(-1, Math.min(1, buffer.getChannelData(channel)[i]));
                view.setInt16(offset, sample < 0 ? sample * 0x8000 : sample * 0x7FFF, true);
                offset += 2;
            }
        }
        
        return new Blob([arrayBuffer], { type: 'audio/wav' });
    }

    // Download audio file
    downloadAudio(downloadUrl, fileName) {
        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = `${fileName.replace('.pdf', '')}_audio.wav`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        // Clean up the URL object
        setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
        
        this.showNotification('Audio download started!', 'success');
    }

    // Generate and download audio for regular chat messages
    async generateAndDownloadAudio(text) {
        try {
            this.showNotification('Generating audio file...', 'info');
            
            // Generate audio blob
            const audioBlob = await this.generateAudioBlob(text);
            const downloadUrl = URL.createObjectURL(audioBlob);
            
            // Create filename based on text content
            const timestamp = new Date().toISOString().slice(0, 19).replace(/:/g, '-');
            const filename = `j3m_audio_${timestamp}.wav`;
            
            // Download the file
            const link = document.createElement('a');
            link.href = downloadUrl;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Clean up
            setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
            
            this.showNotification('Audio download started!', 'success');
            
        } catch (error) {
            console.error('Error generating audio:', error);
            this.showNotification('Failed to generate audio. Please try again.', 'error');
        }
    }
    
    // Settings management
    showSettings() {
        this.loadSettings();
        this.settingsModal.classList.add('show');
    }
    
    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
        }
    }
    
    saveSettings() {
        const settings = {
            voice: this.modalVoiceSelect.value,
            speed: parseFloat(this.modalSpeedSlider.value),
            pitch: parseFloat(this.modalPitchSlider.value),
            autoPlay: this.autoPlayCheckbox.checked,
            darkMode: this.darkModeCheckbox.checked
        };
        
        localStorage.setItem('j3m_settings', JSON.stringify(settings));
        
        // Apply settings
        this.applySettings(settings);
        
        // Close modal
        this.closeModal('settingsModal');
        
        this.showNotification('Settings saved successfully!', 'success');
    }
    
    loadSettings() {
        const saved = localStorage.getItem('j3m_settings');
        if (saved) {
            try {
                const settings = JSON.parse(saved);
                this.applySettings(settings);
                
                // Update modal values
                if (this.modalVoiceSelect) this.modalVoiceSelect.value = settings.voice || 'en-US-Wavenet-D';
                if (this.modalSpeedSlider) {
                    this.modalSpeedSlider.value = settings.speed || 1.0;
                    this.modalSpeedValue.textContent = settings.speed || 1.0;
                }
                if (this.modalPitchSlider) {
                    this.modalPitchSlider.value = settings.pitch || 1.0;
                    this.modalPitchValue.textContent = settings.pitch || 1.0;
                }
                if (this.autoPlayCheckbox) this.autoPlayCheckbox.checked = settings.autoPlay || false;
                if (this.darkModeCheckbox) this.darkModeCheckbox.checked = settings.darkMode || false;
            } catch (e) {
                console.error('Error loading settings:', e);
            }
        }
    }
    
    applySettings(settings) {
        // Apply voice settings
        if (this.voiceSelect) this.voiceSelect.value = settings.voice || 'en-US-Wavenet-D';
        if (this.speedSlider) {
            this.speedSlider.value = settings.speed || 1.0;
            this.speedValue.textContent = settings.speed || 1.0;
        }
        if (this.pitchSlider) {
            this.pitchSlider.value = settings.pitch || 1.0;
            this.pitchValue.textContent = settings.pitch || 1.0;
        }
        
        // Apply theme
        if (settings.darkMode) {
            this.currentTheme = 'dark';
            this.applyTheme();
        }
    }
    
    showFabMenu() {
        // Create floating menu
        const menu = document.createElement('div');
        menu.className = 'fab-menu';
        menu.innerHTML = `
            <div class="fab-menu-item" onclick="chatbot.showSettings()">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </div>
            <div class="fab-menu-item" onclick="chatbot.clearChat()">
                <i class="fas fa-trash"></i>
                <span>Clear Chat</span>
            </div>
            <div class="fab-menu-item" onclick="chatbot.exportChat()">
                <i class="fas fa-download"></i>
                <span>Export Chat</span>
            </div>
        `;
        
        // Style the menu
        menu.style.cssText = `
            position: fixed;
            bottom: 80px;
            right: 2rem;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            z-index: 1000;
            min-width: 150px;
            animation: slideUp 0.3s ease;
        `;
        
        document.body.appendChild(menu);
        
        // Remove menu when clicking elsewhere
        const removeMenu = () => {
            if (menu.parentNode) {
                menu.parentNode.removeChild(menu);
            }
            document.removeEventListener('click', removeMenu);
        };
        
        setTimeout(() => {
            document.addEventListener('click', removeMenu);
        }, 100);
    }
    
    exportChat() {
        const chatData = {
            timestamp: new Date().toISOString(),
            messages: this.chatHistory
        };
        
        const dataStr = JSON.stringify(chatData, null, 2);
        const dataBlob = new Blob([dataStr], {type: 'application/json'});
        
        const link = document.createElement('a');
        link.href = URL.createObjectURL(dataBlob);
        link.download = `j3m_chat_${new Date().toISOString().slice(0, 10)}.json`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        this.showNotification('Chat exported successfully!', 'success');
    }
    
    showProgress(progress, text) {
        if (this.progressFill) {
            this.progressFill.style.width = `${progress}%`;
        }
        if (this.progressText) {
            this.progressText.textContent = text;
        }
        this.progressModal.classList.add('show');
    }
    
    hideProgress() {
        this.progressModal.classList.remove('show');
    }
    
    // Enhanced audio generation with progress
    async generateAudioWithProgress(text) {
        this.showProgress(0, 'Initializing audio generation...');
        
        try {
            // Simulate progress steps
            const steps = [
                { progress: 20, text: 'Analyzing text...' },
                { progress: 40, text: 'Processing pronunciation...' },
                { progress: 60, text: 'Generating speech...' },
                { progress: 80, text: 'Optimizing audio quality...' },
                { progress: 100, text: 'Finalizing audio...' }
            ];
            
            for (let i = 0; i < steps.length; i++) {
                await new Promise(resolve => setTimeout(resolve, 500));
                this.showProgress(steps[i].progress, steps[i].text);
            }
            
            // Generate actual audio
            const audioBlob = await this.generateAudioBlob(text);
            
            this.hideProgress();
            return audioBlob;
            
        } catch (error) {
            this.hideProgress();
            throw error;
        }
    }
}

// Global functions for HTML onclick handlers
function scrollToChat() {
    document.querySelector('.chatbot-section').scrollIntoView({ behavior: 'smooth' });
}

function showDemo() {
    window.open('demo.html', '_blank');
}

function closeModal(modalId) {
    if (window.chatbot) {
        window.chatbot.closeModal(modalId);
    }
}

function saveSettings() {
    if (window.chatbot) {
        window.chatbot.saveSettings();
    }
}

// Add CSS animations for notifications
const notificationStyles = document.createElement('style');
notificationStyles.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .typing-indicator .typing-dots {
        display: flex;
        gap: 4px;
        align-items: center;
    }
    
    .typing-indicator .typing-dots span {
        width: 8px;
        height: 8px;
        background-color: var(--text-muted);
        border-radius: 50%;
        animation: typingBounce 1.4s infinite ease-in-out;
    }
    
    .typing-indicator .typing-dots span:nth-child(1) { animation-delay: -0.32s; }
    .typing-indicator .typing-dots span:nth-child(2) { animation-delay: -0.16s; }
    
    @keyframes typingBounce {
        0%, 80%, 100% {
            transform: scale(0.8);
            opacity: 0.5;
        }
        40% {
            transform: scale(1);
            opacity: 1;
        }
    }
`;
document.head.appendChild(notificationStyles);

// Initialize chatbot when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Randomize background variant on each load
    const variants = ['bg-variant-a', 'bg-variant-b', 'bg-variant-c'];
    const pick = variants[Math.floor(Math.random() * variants.length)];
    document.body.classList.add(pick);

    window.chatbot = new J3MChatbot();
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', (e) => {
        // Ctrl/Cmd + K to focus chat input
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            chatbot.chatInput.focus();
        }
        
        // Ctrl/Cmd + L to toggle theme
        if ((e.ctrlKey || e.metaKey) && e.key === 'l') {
            e.preventDefault();
            chatbot.toggleTheme();
        }
    });
    
    // Add right-click context menu for chat window
    chatbot.chatWindow.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        
        const contextMenu = document.createElement('div');
        contextMenu.className = 'context-menu';
        contextMenu.innerHTML = `
            <div class="context-menu-item" onclick="chatbot.clearChat()">
                <i class="fas fa-trash"></i> Clear Chat
            </div>
            <div class="context-menu-item" onclick="navigator.clipboard.writeText(chatbot.chatWindow.innerText)">
                <i class="fas fa-copy"></i> Copy Chat
            </div>
        `;
        
        // Style the context menu
        contextMenu.style.cssText = `
            position: fixed;
            top: ${e.clientY}px;
            left: ${e.clientX}px;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            box-shadow: var(--shadow-lg);
            z-index: 10000;
            min-width: 150px;
        `;
        
        document.body.appendChild(contextMenu);
        
        // Remove context menu when clicking elsewhere
        const removeContextMenu = () => {
            if (contextMenu.parentNode) {
                contextMenu.parentNode.removeChild(contextMenu);
            }
            document.removeEventListener('click', removeContextMenu);
        };
        
        setTimeout(() => {
            document.addEventListener('click', removeContextMenu);
        }, 100);
    });
    
    // Add context menu styles
    const contextMenuStyles = document.createElement('style');
    contextMenuStyles.textContent = `
        .context-menu-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-primary);
            transition: background-color 0.2s ease;
        }
        
        .context-menu-item:hover {
            background-color: var(--bg-secondary);
        }
        
        .context-menu-item i {
            width: 16px;
            color: var(--text-secondary);
        }
    `;
    document.head.appendChild(contextMenuStyles);
    
    console.log('J3M Chatbot initialized successfully! 🚀');
    console.log('Keyboard shortcuts: Ctrl/Cmd + K (focus input), Ctrl/Cmd + L (toggle theme)');
});
