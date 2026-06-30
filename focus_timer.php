<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$page_title = 'Focus Timer';
include 'frontend/includes/header.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/focus_timer.css">

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-lg timer-card">
                <div class="card-body text-center">
                    <h1 class="card-title">Focus Timer</h1>
                    <p class="text-muted">Select a duration and start your focused study session.</p>

                    <div id="session-status" class="session-status my-3">Ready</div>

                    <div class="timer-display-wrapper">
                        <div id="timer-display" class="timer-display">25:00</div>
                    </div>

                    <div id="session-setup" class="my-4">
                        <label for="duration-select" class="form-label">Session Duration:</label>
                        <select id="duration-select" class="form-select w-50 mx-auto">
                            <option value="25" selected>25 Minutes (Pomodoro)</option>
                            <option value="50">50 Minutes</option>
                            <option value="90">90 Minutes</option>
                        </select>
                    </div>

                    <div id="timer-controls" class="timer-controls">
                        <button id="start-btn" class="btn btn-success btn-lg"><i class="fas fa-play"></i> Start</button>
                        <button id="pause-btn" class="btn btn-warning btn-lg" style="display: none;"><i class="fas fa-pause"></i> Pause</button>
                        <button id="resume-btn" class="btn btn-success btn-lg" style="display: none;"><i class="fas fa-play"></i> Resume</button>
                        <button id="stop-btn" class="btn btn-danger btn-lg" style="display: none;"><i class="fas fa-stop"></i> Stop</button>
                    </div>

                    <div id="completion-message" class="alert alert-success mt-4" style="display: none;">
                        <h4>Session Complete!</h4>
                        <p>Great job! You've completed a focused study session. Take a short break before your next one.</p>
                        <button id="new-session-btn" class="btn btn-primary">Start New Session</button>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const timerDisplay = document.getElementById('timer-display');
    const sessionStatus = document.getElementById('session-status');
    const durationSelect = document.getElementById('duration-select');
    const sessionSetup = document.getElementById('session-setup');
    const completionMessage = document.getElementById('completion-message');

    const startBtn = document.getElementById('start-btn');
    const pauseBtn = document.getElementById('pause-btn');
    const resumeBtn = document.getElementById('resume-btn');
    const stopBtn = document.getElementById('stop-btn');
    const newSessionBtn = document.getElementById('new-session-btn');

    let timerInterval;
    let timeLeft;

    function formatTime(seconds) {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`;
    }

    function updateTimerDisplay() {
        timerDisplay.textContent = formatTime(timeLeft);
        document.title = `${formatTime(timeLeft)} - Focus Timer`;
    }

    function startCountdown() {
        timerInterval = setInterval(() => {
            if (timeLeft > 0) {
                timeLeft--;
                updateTimerDisplay();
            } else {
                clearInterval(timerInterval);
                handleSessionAction('complete');
            }
        }, 1000);
    }

    function updateUI(state) {
        sessionSetup.style.display = 'none';
        startBtn.style.display = 'none';
        pauseBtn.style.display = 'none';
        resumeBtn.style.display = 'none';
        stopBtn.style.display = 'none';
        completionMessage.style.display = 'none';

        sessionStatus.textContent = state.status.charAt(0).toUpperCase() + state.status.slice(1);
        sessionStatus.className = `session-status status-${state.status}`;

        timeLeft = state.time_left;
        updateTimerDisplay();

        if (state.status === 'running') {
            pauseBtn.style.display = 'inline-block';
            stopBtn.style.display = 'inline-block';
            startCountdown();
        } else if (state.status === 'paused') {
            resumeBtn.style.display = 'inline-block';
            stopBtn.style.display = 'inline-block';
        } else if (state.status === 'completed' || state.status === 'stopped') {
            completionMessage.style.display = 'block';
            if (state.status === 'completed') {
                completionMessage.querySelector('h4').textContent = 'Session Complete!';
                completionMessage.querySelector('p').textContent = 'Great job! You\'ve completed a focused study session. Take a short break before your next one.';
            } else {
                completionMessage.querySelector('h4').textContent = 'Session Stopped';
                completionMessage.querySelector('p').textContent = 'You stopped the session. Every minute counts. Start a new session when you are ready!';
            }
        } else { // Ready state
            resetToReady();
        }
    }

    function resetToReady() {
        clearInterval(timerInterval);
        sessionSetup.style.display = 'block';
        startBtn.style.display = 'inline-block';
        pauseBtn.style.display = 'none';
        resumeBtn.style.display = 'none';
        stopBtn.style.display = 'none';
        completionMessage.style.display = 'none';
        
        const defaultDuration = parseInt(durationSelect.value, 10);
        timeLeft = defaultDuration * 60;
        updateTimerDisplay();
        sessionStatus.textContent = 'Ready';
        sessionStatus.className = 'session-status status-ready';
        document.title = 'Focus Timer';
    }

    async function handleSessionAction(action, duration = null) {
        clearInterval(timerInterval);
        const formData = new FormData();
        formData.append('action', action);
        if (duration) {
            formData.append('duration', duration);
        }

        try {
            const response = await fetch('<?php echo BASE_URL; ?>/backend/php/focus_session_handler.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            if (data.success) {
                updateUI(data.state);
            } else {
                alert('Error: ' + data.message);
                resetToReady();
            }
        } catch (error) {
            console.error('Session action failed:', error);
            alert('A network error occurred. Please check your connection and try again.');
            resetToReady();
        }
    }

    // Event Listeners
    startBtn.addEventListener('click', () => {
        const duration = parseInt(durationSelect.value, 10);
        handleSessionAction('start', duration);
    });

    pauseBtn.addEventListener('click', () => handleSessionAction('pause'));
    resumeBtn.addEventListener('click', () => handleSessionAction('resume'));
    stopBtn.addEventListener('click', () => {
        if (confirm('Are you sure you want to stop this session? Progress will be saved.')) {
            handleSessionAction('stop');
        }
    });

    newSessionBtn.addEventListener('click', () => {
        resetToReady();
    });

    durationSelect.addEventListener('change', () => {
        if (sessionStatus.textContent === 'Ready') {
            timeLeft = parseInt(durationSelect.value, 10) * 60;
            updateTimerDisplay();
        }
    });

    // Initial check for an active session when the page loads
    handleSessionAction('status');
});
</script>

### 5. Create the Backend Session Handler (`focus_session_handler.php`)

This is the core of the feature. This new backend script manages the state of the focus session in the database. It handles starting, pausing, resuming, and stopping sessions, ensuring time is calculated accurately on the server.

```diff