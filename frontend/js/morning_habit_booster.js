document.addEventListener('DOMContentLoaded', function() {
    const habitListContainer = document.getElementById('habit-list');
    const moodButtons = document.querySelectorAll('.mood-btn');
    const moodSuggestion = document.getElementById('mood-suggestion');

    if (!habitListContainer) return;

    const moodSuggestions = {
        happy: "Great to hear! Let's ride this positive wave. A quick 5-minute walk can boost it even more.",
        tired: "It's okay to feel tired. Make sure you get enough sleep tonight. A short, 10-minute power nap could help.",
        stressed: "Deep breaths. Try a 2-minute meditation. Focusing on your breath can calm your mind.",
        low_energy: "A glass of water and a healthy snack might help. Sometimes, a little fuel is all you need.",
        normal: "A solid start. Let's make today productive. What's the first small goal you can achieve?"
    };

    async function fetchHabits() {
        try {
            const response = await fetch('backend/php/habit-tracker-handler.php?action=get_habits_status');
            const data = await response.json();
            if (data.success) {
                renderHabits(data.habits);
            } else {
                habitListContainer.innerHTML = '<p class="text-danger">Could not load habits.</p>';
            }
        } catch (error) {
            console.error('Error fetching habits:', error);
            habitListContainer.innerHTML = '<p class="text-danger">Error connecting to the service.</p>';
        }
    }

    function renderHabits(habits) {
        habitListContainer.innerHTML = '';
        habits.forEach(habit => {
            const weeklyProgress = (habit.weekly_completed_count / 7) * 100;
            const habitCard = `
                <div class="col">
                    <div class="card h-100 habit-card ${habit.is_completed ? 'completed' : ''}" data-habit-id="${habit.id}">
                        <div class="card-body text-center">
                            <i class="${habit.icon_class} fa-2x mb-2"></i>
                            <h5 class="card-title">${habit.title}</h5>
                            <p class="card-text text-muted small">${habit.description}</p>
                            <button class="btn btn-sm mark-completed-btn" ${habit.is_completed ? 'disabled' : ''}>
                                ${habit.is_completed ? 'Completed!' : 'Mark as Done'}
                            </button>
                            <div class="progress mt-2" title="${habit.weekly_completed_count} of 7 days this week">
                                <div class="progress-bar bg-info" role="progressbar" style="width: ${weeklyProgress}%;" aria-valuenow="${weeklyProgress}" aria-valuemin="0" aria-valuemax="100">${habit.weekly_completed_count}/7</div>
                            </div>
                        </div>
                    </div>
                </div>`;
            habitListContainer.insertAdjacentHTML('beforeend', habitCard);
        });

        addHabitEventListeners();
    }

    function addHabitEventListeners() {
        document.querySelectorAll('.mark-completed-btn').forEach(button => {
            button.addEventListener('click', async function() {
                const card = this.closest('.habit-card');
                const habitId = card.dataset.habitId;
                this.disabled = true;

                const formData = new FormData();
                formData.append('action', 'mark_habit_complete');
                formData.append('habit_id', habitId);

                try {
                    const response = await fetch('backend/php/habit-tracker-handler.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await response.json();
                    if (data.success) {
                        card.classList.add('completed');
                        this.textContent = 'Completed!';
                        // Optionally refresh habits to update weekly count, or manually update it
                        fetchHabits(); 
                    } else {
                        this.disabled = false;
                    }
                } catch (error) {
                    console.error('Error marking habit:', error);
                    this.disabled = false;
                }
            });
        });
    }

    async function fetchMood() {
        try {
            const response = await fetch('backend/php/habit-tracker-handler.php?action=get_mood');
            const data = await response.json();
            if (data.success && data.mood) {
                updateMoodUI(data.mood);
            }
        } catch (error) {
            console.error('Error fetching mood:', error);
        }
    }

    function updateMoodUI(mood) {
        moodButtons.forEach(btn => {
            if (btn.dataset.mood === mood) {
                btn.classList.add('active');
                moodSuggestion.textContent = moodSuggestions[mood];
                moodSuggestion.classList.remove('d-none');
            } else {
                btn.classList.remove('active');
            }
            btn.disabled = true; // Disable all mood buttons after one is selected for the day
        });
    }

    moodButtons.forEach(button => {
        button.addEventListener('click', async function() {
            const mood = this.dataset.mood;
            
            const formData = new FormData();
            formData.append('action', 'log_mood');
            formData.append('mood', mood);

            try {
                const response = await fetch('backend/php/habit-tracker-handler.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                if (data.success) {
                    updateMoodUI(mood);
                }
            } catch (error) {
                console.error('Error logging mood:', error);
            }
        });
    });

    // Initial fetch
    fetchHabits();
    fetchMood();
});