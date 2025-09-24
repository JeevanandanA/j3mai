# J3M - AI Textbook to Audio Generator

A modern, AI-powered web application that converts textbook content into high-quality audio using advanced text-to-speech technology.

## Features

### 🎯 Core Functionality
- **Text-to-Speech Conversion**: Transform any text into natural-sounding audio
- **PDF Processing**: Upload and extract text from PDF files automatically
- **Multiple Voice Options**: Choose from various voice types and languages
- **Audio Customization**: Adjust speed, pitch, and voice characteristics
- **Real-time Preview**: Listen to audio before downloading

### 🎨 Modern UI/UX
- **Glass Morphism Design**: Beautiful, modern interface with glass effects
- **Dark/Light Theme**: Toggle between themes with persistent settings
- **Responsive Design**: Works perfectly on desktop, tablet, and mobile
- **Smooth Animations**: Engaging micro-interactions and transitions
- **Progress Indicators**: Real-time feedback during audio generation

### 🔧 Advanced Features
- **Voice Settings**: Customize speaking speed, pitch, and voice selection
- **Batch Processing**: Convert multiple texts at once
- **Chat Interface**: Interactive chatbot for easy text input
- **Export Options**: Download audio files in WAV format
- **Settings Management**: Persistent user preferences
- **Floating Action Menu**: Quick access to common functions

## Technology Stack

### Frontend
- **HTML5**: Semantic markup with accessibility features
- **CSS3**: Modern styling with CSS Grid, Flexbox, and animations
- **JavaScript (ES6+)**: Vanilla JS with modern features
- **Font Awesome**: Icon library for UI elements
- **PDF.js**: Client-side PDF processing

### Backend
- **PHP 7.4+**: Server-side processing and API endpoints
- **MySQL 8.0+**: Database for user management and audio history
- **Google Cloud TTS**: High-quality text-to-speech service
- **RESTful API**: Clean API design for frontend communication

### Database Schema
- **Users**: User accounts and authentication
- **Sessions**: Secure session management
- **Audio Generations**: Track audio generation history
- **File Uploads**: Manage uploaded files and metadata
- **User Preferences**: Store user settings and preferences

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 8.0 or higher
- Web server (Apache/Nginx)
- Google Cloud TTS API key

### Setup Steps

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd j3m-audio-generator
   ```

2. **Configure the database**
   - Update `backend/config/database.php` with your MySQL credentials
   - Run the setup script: `php backend/setup.php`

3. **Configure API keys**
   - Get a Google Cloud TTS API key
   - Update `GOOGLE_TTS_API_KEY` in `backend/config/config.php`

4. **Set up web server**
   - Point your web server to the project directory
   - Ensure PHP and MySQL are properly configured

5. **Access the application**
   - Open your browser and navigate to the application URL
   - Default admin credentials: `admin` / `admin123`

## Usage

### Basic Usage
1. **Enter Text**: Type or paste your textbook content in the chat interface
2. **Choose Voice**: Select your preferred voice and adjust settings
3. **Generate Audio**: Click the send button to start audio generation
4. **Download**: Download the generated audio file

### Advanced Features
- **PDF Upload**: Click the file button to upload and process PDF files
- **Voice Settings**: Use the settings button to customize voice parameters
- **Batch Processing**: Upload multiple texts for batch conversion
- **Export Chat**: Export your conversation history

### Voice Customization
- **Voice Selection**: Choose from multiple voice types
- **Speed Control**: Adjust speaking speed (0.5x to 2.0x)
- **Pitch Control**: Modify voice pitch (0.5x to 2.0x)
- **Auto-play**: Enable automatic playback of generated audio

## API Endpoints

### Authentication
- `POST /backend/api/auth.php?action=register` - User registration
- `POST /backend/api/auth.php?action=login` - User login
- `POST /backend/api/auth.php?action=logout` - User logout
- `GET /backend/api/auth.php?action=profile` - Get user profile

### Text-to-Speech
- `POST /backend/api/tts.php?action=generate` - Generate audio from text
- `POST /backend/api/tts.php?action=batch` - Batch audio generation
- `GET /backend/api/tts.php?action=voices` - Get available voices
- `GET /backend/api/tts.php?action=history` - Get generation history

## Configuration

### Environment Variables
- `GOOGLE_TTS_API_KEY`: Your Google Cloud TTS API key
- `TTS_PROVIDER`: TTS service provider (google, azure, amazon)
- `MAX_FILE_SIZE`: Maximum file upload size (default: 10MB)
- `RATE_LIMIT_REQUESTS`: API rate limit per hour (default: 100)

### Database Configuration
Update `backend/config/database.php`:
```php
private $host = 'localhost';
private $db_name = 'j3m_audio_generator';
private $username = 'your_username';
private $password = 'your_password';
```

## Security Features

- **Input Validation**: All inputs are validated and sanitized
- **Rate Limiting**: API endpoints are rate-limited to prevent abuse
- **Session Management**: Secure session handling with expiration
- **File Upload Security**: Restricted file types and size limits
- **SQL Injection Protection**: Prepared statements for all database queries
- **XSS Protection**: Output encoding and content security policies

## Performance Optimization

- **Lazy Loading**: Components load only when needed
- **Caching**: Browser caching for static assets
- **Compression**: Gzip compression for API responses
- **Database Indexing**: Optimized database queries with proper indexes
- **CDN Ready**: Static assets can be served from CDN

## Browser Support

- **Chrome**: 80+
- **Firefox**: 75+
- **Safari**: 13+
- **Edge**: 80+
- **Mobile Browsers**: iOS Safari 13+, Chrome Mobile 80+

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- Create an issue on GitHub
- Check the documentation
- Contact the development team

## Changelog

### Version 1.0.0
- Initial release
- Basic text-to-speech functionality
- PDF processing
- Modern UI with glass morphism design
- User authentication and session management
- Voice customization options
- Mobile-responsive design

---

**J3M Audio Generator** - Transform your textbooks into voice with AI technology.