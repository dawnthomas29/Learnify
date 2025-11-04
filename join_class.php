<?php 
$room = $_GET['room']; // room name from URL
$role = $_GET['role'] ?? 'student'; // Get role from URL parameter, default to student
$userType = $_GET['type'] ?? 'student'; // Alternative parameter name
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Class - <?= ucfirst($role) ?> Mode</title>
    <script src="https://meet.jit.si/external_api.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            overflow: hidden;
            height: 100vh;
        }

        .classroom-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 60px;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            color: white;
        }

        .classroom-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .room-name {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .role-indicator {
            background: <?= $role === 'teacher' ? 'linear-gradient(135deg, #10b981 0%, #059669 100%)' : 'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)' ?>;
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .controls-panel {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .control-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .control-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .main-container {
            display: flex;
            height: 100vh;
            padding-top: 60px;
        }

        #jitsi-container {
            flex: 1;
            height: calc(100vh - 60px);
            position: relative;
        }

        .sidebar {
            width: 320px;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(20px);
            border-left: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            transform: translateX(100%);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            z-index: 999;
        }

        .sidebar.open {
            transform: translateX(0);
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
        }

        .sidebar-header h3 {
            font-size: 1.2rem;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-tabs {
            display: flex;
            gap: 5px;
            margin-top: 15px;
        }

        .sidebar-tab {
            flex: 1;
            padding: 8px 12px;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: rgba(255, 255, 255, 0.7);
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .sidebar-tab.active {
            background: <?= $role === 'teacher' ? '#10b981' : '#3b82f6' ?>;
            color: white;
        }

        .sidebar-content {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }

        .chat-container {
            display: none;
        }

        .chat-container.active {
            display: block;
        }

        .chat-messages {
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .chat-message {
            margin-bottom: 12px;
            padding: 8px 12px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            color: white;
            font-size: 0.9rem;
        }

        .chat-input-container {
            display: flex;
            gap: 10px;
        }

        .chat-input {
            flex: 1;
            padding: 12px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: white;
            font-size: 0.9rem;
        }

        .chat-input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .chat-send {
            padding: 12px 16px;
            background: <?= $role === 'teacher' ? '#10b981' : '#3b82f6' ?>;
            border: none;
            border-radius: 8px;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .participants-container {
            display: none;
        }

        .participants-container.active {
            display: block;
        }

        .participant-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            margin-bottom: 8px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            color: white;
            transition: all 0.3s ease;
        }

        .participant-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .participant-avatar {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .participant-info {
            flex: 1;
        }

        .participant-name {
            font-weight: 500;
            font-size: 0.9rem;
        }

        .participant-status {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.6);
        }

        .teacher-controls {
            display: <?= $role === 'teacher' ? 'block' : 'none' ?>;
        }

        .teacher-control-section {
            margin-bottom: 25px;
        }

        .teacher-control-section h4 {
            color: white;
            font-size: 1rem;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .control-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .teacher-btn {
            padding: 10px 12px;
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid #10b981;
            color: #10b981;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .teacher-btn:hover {
            background: rgba(16, 185, 129, 0.3);
        }

        .sidebar-toggle {
            position: fixed;
            top: 50%;
            right: 20px;
            transform: translateY(-50%);
            background: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 12px 15px;
            border-radius: 50px;
            cursor: pointer;
            z-index: 1001;
            transition: all 0.3s ease;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .sidebar-toggle:hover {
            background: rgba(15, 23, 42, 1);
            transform: translateY(-50%) scale(1.1);
        }

        .connection-status {
            position: fixed;
            bottom: 20px;
            left: 20px;
            padding: 8px 16px;
            background: rgba(16, 185, 129, 0.9);
            color: white;
            border-radius: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 6px;
            z-index: 1000;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: absolute;
                top: 0;
                left: 0;
                height: 100%;
                background: rgba(15, 23, 42, 0.98);
            }
            
            .classroom-header {
                padding: 0 15px;
            }
            
            .room-name {
                font-size: 1rem;
            }
            
            .sidebar-toggle {
                right: 15px;
                padding: 10px 12px;
            }
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.95);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            color: white;
            font-size: 1.1rem;
            transition: opacity 0.5s ease;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top: 3px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div style="text-align: center;">
            <div class="loading-spinner"></div>
            <div>Initializing Live Class...</div>
        </div>
    </div>

    <!-- Header -->
    <div class="classroom-header">
        <div class="classroom-info">
            <i class="fas fa-chalkboard-teacher"></i>
            <span class="room-name">Room: <?= htmlspecialchars($room) ?></span>
            <div class="role-indicator">
                <i class="fas fa-<?= $role === 'teacher' ? 'user-tie' : 'user-graduate' ?>"></i>
                <?= ucfirst($role) ?> Mode
            </div>
        </div>
        
        <div class="controls-panel">
            <?php if($role === 'teacher'): ?>
            <button class="control-btn" onclick="toggleRecording()" id="recordBtn">
                <i class="fas fa-record-vinyl"></i> Record
            </button>
            <button class="control-btn" onclick="muteAll()" id="muteAllBtn">
                <i class="fas fa-microphone-slash"></i> Mute All
            </button>
            <?php endif; ?>
            <button class="control-btn" onclick="toggleFullscreen()">
                <i class="fas fa-expand"></i> Fullscreen
            </button>
        </div>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Jitsi Container -->
        <div id="jitsi-container"></div>
        
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>
                    <i class="fas fa-comments"></i>
                    Class Tools
                </h3>
                <div class="sidebar-tabs">
                    <button class="sidebar-tab active" onclick="switchTab('chat')">
                        <i class="fas fa-comment"></i> Chat
                    </button>
                    <button class="sidebar-tab" onclick="switchTab('participants')">
                        <i class="fas fa-users"></i> People
                    </button>
                    <?php if($role === 'teacher'): ?>
                    <button class="sidebar-tab" onclick="switchTab('controls')">
                        <i class="fas fa-cog"></i> Controls
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sidebar-content">
                <!-- Chat Tab -->
                <div class="chat-container active" id="chatTab">
                    <div class="chat-messages" id="chatMessages">
                        <div class="chat-message">
                            <strong>System:</strong> Welcome to the live class!
                        </div>
                    </div>
                    <div class="chat-input-container">
                        <input type="text" class="chat-input" placeholder="Type your message..." id="chatInput">
                        <button class="chat-send" onclick="sendMessage()">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>

                <!-- Participants Tab -->
                <div class="participants-container" id="participantsTab">
                    <div id="participantsList">
                        <div class="participant-item">
                            <div class="participant-avatar">T</div>
                            <div class="participant-info">
                                <div class="participant-name">Teacher</div>
                                <div class="participant-status">Host • Online</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Teacher Controls Tab -->
                <?php if($role === 'teacher'): ?>
                <div class="teacher-controls" id="controlsTab">
                    <div class="teacher-control-section">
                        <h4><i class="fas fa-volume-up"></i> Audio Controls</h4>
                        <div class="control-grid">
                            <button class="teacher-btn" onclick="muteAll()">
                                <i class="fas fa-microphone-slash"></i> Mute All
                            </button>
                            <button class="teacher-btn" onclick="unmuteAll()">
                                <i class="fas fa-microphone"></i> Unmute All
                            </button>
                        </div>
                    </div>

                    <div class="teacher-control-section">
                        <h4><i class="fas fa-video"></i> Video Controls</h4>
                        <div class="control-grid">
                            <button class="teacher-btn" onclick="stopAllVideo()">
                                <i class="fas fa-video-slash"></i> Stop Videos
                            </button>
                            <button class="teacher-btn" onclick="startAllVideo()">
                                <i class="fas fa-video"></i> Start Videos
                            </button>
                        </div>
                    </div>

                    <div class="teacher-control-section">
                        <h4><i class="fas fa-record-vinyl"></i> Recording</h4>
                        <div class="control-grid">
                            <button class="teacher-btn" onclick="startRecording()">
                                <i class="fas fa-play"></i> Start Record
                            </button>
                            <button class="teacher-btn" onclick="stopRecording()">
                                <i class="fas fa-stop"></i> Stop Record
                            </button>
                        </div>
                    </div>

                    <div class="teacher-control-section">
                        <h4><i class="fas fa-share-square"></i> Screen Sharing</h4>
                        <div class="control-grid">
                            <button class="teacher-btn" onclick="startScreenShare()">
                                <i class="fas fa-desktop"></i> Share Screen
                            </button>
                            <button class="teacher-btn" onclick="stopScreenShare()">
                                <i class="fas fa-stop"></i> Stop Share
                            </button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar Toggle Button -->
    <button class="sidebar-toggle" onclick="toggleSidebar()" id="sidebarToggle">
        <i class="fas fa-chevron-left"></i>
    </button>

    <!-- Connection Status -->
    <div class="connection-status" id="connectionStatus">
        <div class="status-dot"></div>
        Connecting...
    </div>

    <script>
    const domain = "meet.jit.si";
    const userRole = "<?= $role ?>";
    let api;
    let sidebarOpen = false;
    let isRecording = false;
    
    // Different configurations based on role
    const teacherConfig = {
        roomName: "<?= $room ?>",
        width: "100%",
        height: "100%",
        parentNode: document.getElementById('jitsi-container'),
        configOverwrite: {
            startWithAudioMuted: false,
            startWithVideoMuted: false,
            enableWelcomePage: false,
            prejoinPageEnabled: false,
            toolbarButtons: [
                'microphone', 'camera', 'closedcaptions', 'desktop', 'fullscreen',
                'fodeviceselection', 'hangup', 'profile', 'chat', 'recording',
                'livestreaming', 'etherpad', 'sharedvideo', 'settings', 'raisehand',
                'videoquality', 'filmstrip', 'feedback', 'stats', 'shortcuts',
                'tileview', 'select-background', 'download', 'help', 'mute-everyone',
                'security'
            ]
        },
        interfaceConfigOverwrite: {
            filmStripOnly: false,
            SHOW_JITSI_WATERMARK: false,
            SHOW_WATERMARK_FOR_GUESTS: false,
            TOOLBAR_ALWAYS_VISIBLE: true,
            DEFAULT_BACKGROUND: '#474747',
            DISABLE_VIDEO_BACKGROUND: false,
            INITIAL_TOOLBAR_TIMEOUT: 20000,
            TOOLBAR_TIMEOUT: 4000
        },
        userInfo: {
            displayName: 'Teacher',
            email: 'teacher@example.com'
        }
    };

    const studentConfig = {
        roomName: "<?= $room ?>",
        width: "100%",
        height: "100%",
        parentNode: document.getElementById('jitsi-container'),
        configOverwrite: {
            startWithAudioMuted: true,
            startWithVideoMuted: true,
            enableWelcomePage: false,
            prejoinPageEnabled: true,
            toolbarButtons: [
                'microphone', 'camera', 'hangup', 'chat', 'raisehand',
                'tileview', 'select-background'
            ]
        },
        interfaceConfigOverwrite: {
            filmStripOnly: false,
            SHOW_JITSI_WATERMARK: false,
            SHOW_WATERMARK_FOR_GUESTS: false,
            TOOLBAR_ALWAYS_VISIBLE: false,
            DEFAULT_BACKGROUND: '#474747',
            DISABLE_VIDEO_BACKGROUND: true,
            INITIAL_TOOLBAR_TIMEOUT: 10000,
            TOOLBAR_TIMEOUT: 2000
        },
        userInfo: {
            displayName: 'Student'
        }
    };

    // Select configuration based on role
    const options = userRole === 'teacher' ? teacherConfig : studentConfig;
    
    // Initialize Jitsi Meet
    function initializeJitsi() {
        api = new JitsiMeetExternalAPI(domain, options);

        // Event handlers
        api.addEventListener('ready', () => {
            console.log('Jitsi Meet is ready');
            hideLoading();
            updateConnectionStatus('Connected', true);
            
            if (userRole === 'teacher') {
                api.executeCommand('displayName', 'Teacher - ' + (new Date().toLocaleTimeString()));
            } else {
                api.executeCommand('displayName', 'Student - ' + Math.random().toString(36).substr(2, 5));
            }
        });

        api.addEventListener('participantJoined', (participant) => {
            console.log('Participant joined:', participant);
            addChatMessage('System', `${participant.displayName} joined the class`);
            updateParticipantsList();
            
            if (userRole === 'teacher') {
                console.log('New student joined the class');
            }
        });

        api.addEventListener('participantLeft', (participant) => {
            console.log('Participant left:', participant);
            addChatMessage('System', `${participant.displayName} left the class`);
            updateParticipantsList();
        });

        api.addEventListener('audioMuteStatusChanged', (event) => {
            console.log('Audio mute status changed:', event);
        });

        api.addEventListener('videoConferenceJoined', () => {
            updateConnectionStatus('Connected', true);
        });

        api.addEventListener('videoConferenceLeft', () => {
            updateConnectionStatus('Disconnected', false);
        });

        // Chat events
        api.addEventListener('incomingMessage', (event) => {
            addChatMessage(event.from, event.message);
        });
    }

    // UI Functions
    function toggleSidebar() {
        sidebarOpen = !sidebarOpen;
        const sidebar = document.getElementById('sidebar');
        const toggle = document.getElementById('sidebarToggle');
        
        if (sidebarOpen) {
            sidebar.classList.add('open');
            toggle.innerHTML = '<i class="fas fa-chevron-right"></i>';
        } else {
            sidebar.classList.remove('open');
            toggle.innerHTML = '<i class="fas fa-chevron-left"></i>';
        }
    }

    function switchTab(tabName) {
        // Remove active class from all tabs
        document.querySelectorAll('.sidebar-tab').forEach(tab => tab.classList.remove('active'));
        document.querySelectorAll('.chat-container, .participants-container, .teacher-controls').forEach(container => {
            container.classList.remove('active');
            container.style.display = 'none';
        });

        // Activate selected tab
        event.target.classList.add('active');
        const tabElement = document.getElementById(tabName + 'Tab');
        if (tabElement) {
            tabElement.classList.add('active');
            tabElement.style.display = 'block';
        }
    }

    function addChatMessage(sender, message) {
        const messagesContainer = document.getElementById('chatMessages');
        const messageDiv = document.createElement('div');
        messageDiv.className = 'chat-message';
        messageDiv.innerHTML = `<strong>${sender}:</strong> ${message}`;
        messagesContainer.appendChild(messageDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    function sendMessage() {
        const input = document.getElementById('chatInput');
        const message = input.value.trim();
        if (message && api) {
            api.executeCommand('sendChatMessage', message);
            addChatMessage('You', message);
            input.value = '';
        }
    }

    function updateConnectionStatus(status, connected) {
        const statusElement = document.getElementById('connectionStatus');
        statusElement.innerHTML = `<div class="status-dot"></div> ${status}`;
        statusElement.style.background = connected ? 'rgba(16, 185, 129, 0.9)' : 'rgba(239, 68, 68, 0.9)';
    }

    function hideLoading() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        loadingOverlay.style.opacity = '0';
        setTimeout(() => {
            loadingOverlay.style.display = 'none';
        }, 500);
    }

    function updateParticipantsList() {
        // This would typically get actual participant data from Jitsi
        // For now, it's a placeholder
        console.log('Updating participants list...');
    }

    // Teacher Control Functions
    function toggleRecording() {
        if (!api) return;
        
        if (isRecording) {
            api.executeCommand('stopRecording');
            isRecording = false;
            document.getElementById('recordBtn').innerHTML = '<i class="fas fa-record-vinyl"></i> Record';
        } else {
            api.executeCommand('startRecording', { mode: 'stream' });
            isRecording = true;
            document.getElementById('recordBtn').innerHTML = '<i class="fas fa-stop"></i> Stop Record';
        }
    }

    function muteAll() {
        if (api && userRole === 'teacher') {
            api.executeCommand('muteEveryone');
            addChatMessage('System', 'Teacher muted all participants');
        }
    }

    function unmuteAll() {
        if (api && userRole === 'teacher') {
            api.executeCommand('unmuteEveryone');
            addChatMessage('System', 'Teacher unmuted all participants');
        }
    }

    function startRecording() {
        if (api && userRole === 'teacher') {
            api.executeCommand('startRecording', { mode: 'stream' });
            addChatMessage('System', 'Recording started');
        }
    }

    function stopRecording() {
        if (api && userRole === 'teacher') {
            api.executeCommand('stopRecording');
            addChatMessage('System', 'Recording stopped');
        }
    }

    function startScreenShare() {
        if (api && userRole === 'teacher') {
            api.executeCommand('toggleShareScreen');
        }
    }

    function stopScreenShare() {
        if (api && userRole === 'teacher') {
            api.executeCommand('toggleShareScreen');
        }
    }

    function stopAllVideo() {
        if (api && userRole === 'teacher') {
            // This would require custom implementation
            console.log('Stop all videos command');
        }
    }

    function startAllVideo() {
        if (api && userRole === 'teacher') {
            // This would require custom implementation
            console.log('Start all videos command');
        }
    }

    function toggleFullscreen() {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else {
            document.documentElement.requestFullscreen();
        }
    }

    // Enter key for chat
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && document.activeElement.id === 'chatInput') {
            sendMessage();
        }
    });

    // Initialize when page loads
    window.addEventListener('load', function() {
        setTimeout(initializeJitsi, 1000);
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth <= 768 && sidebarOpen) {
            // Auto-close sidebar on mobile when rotating
        }
    });
    </script>
</body>
</html>