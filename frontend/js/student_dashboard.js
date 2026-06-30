document.addEventListener('DOMContentLoaded', function() {
    // Fetch and display welcome/progress data
    fetch('backend/php/student_dashboard_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                console.error(data.error);
                return;
            }

            // Update Welcome Message
            const welcomeMessage = document.getElementById('welcome-message');
            if (welcomeMessage) {
                welcomeMessage.textContent = `Welcome back, ${data.student_name}!`;
            }

            // Update Progress Bar
            const progressBar = document.getElementById('progress-bar');
            if (progressBar) {
                progressBar.style.width = `${data.weekly_progress}%`;
                progressBar.setAttribute('aria-valuenow', data.weekly_progress);
            }
            
            // Update Progress Text
            const progressText = document.getElementById('progress-text');
            if (progressText) {
                progressText.textContent = `${data.weekly_progress}% of your weekly tasks completed.`;
            }

            // Update Dynamic Message
            const dynamicMessage = document.getElementById('dynamic-message');
            if (dynamicMessage) {
                dynamicMessage.textContent = data.dynamic_message;
            }
        })
        .catch(error => {
            console.error('Error fetching dashboard data:', error);
        });

    // Mood Logging Logic
    const moodIcons = document.querySelectorAll('.mood-icon');
    moodIcons.forEach(icon => {
        icon.addEventListener('click', function() {
            const mood = this.dataset.mood;

            fetch('backend/php/mood-log-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ mood: mood })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove active class from all icons
                    moodIcons.forEach(i => i.classList.remove('active-mood'));
                    // Add active class to the clicked icon
                    this.classList.add('active-mood');
                    console.log('Mood logged:', mood);
                } else {
                    console.error('Failed to log mood:', data.message);
                }
            })
            .catch(error => {
                console.error('Error logging mood:', error);
            });
        });
    });

    // Fetch and display AI Study Plans
    const governmentExamPlansList = document.getElementById('governmentExamPlansList');
    if (governmentExamPlansList) {
        fetch('backend/php/fetch_student_ai_study_plans.php')
            .then(response => response.json())
            .then(data => {
                governmentExamPlansList.innerHTML = ''; // Clear loading message
                if (data.success && data.plans.length > 0) {
                    data.plans.forEach(plan => {
                        const planItem = document.createElement('li');
                        planItem.classList.add('list-group-item', 'd-flex', 'justify-content-between', 'align-items-center');
                        
                        let daysRemainingText;
                        let badgeClass = 'bg-primary';
                        if (plan.days_remaining > 0) {
                            daysRemainingText = `${plan.days_remaining} days left`;
                        } else if (plan.days_remaining === 0) {
                            daysRemainingText = 'Today!';
                            badgeClass = 'bg-success';
                        } else {
                            daysRemainingText = `${Math.abs(plan.days_remaining)} days passed`;
                            badgeClass = 'bg-secondary';
                        }

                        planItem.innerHTML = `
                            <div>
                                <strong>${plan.exam_name}</strong>
                                <small class="text-muted d-block">${plan.exam_date}</small>
                            </div>
                            <span class="badge ${badgeClass} rounded-pill me-2">${daysRemainingText}</span>
                            <a href="view_generated_study_plan.php?plan_id=${plan.plan_id}" class="btn btn-sm btn-outline-primary">View</a>
                        `;
                        governmentExamPlansList.appendChild(planItem);
                    });
                } else {
                    governmentExamPlansList.innerHTML = '<p class="text-center text-muted p-3">No Government Exam study plans found. Generate one from the Government Exam Prep page!</p>';
                }
            })
            .catch(error => {
                console.error('Error fetching Government Exam study plans:', error);
                governmentExamPlansList.innerHTML = '<p class="text-center text-danger p-3">Error loading Government Exam study plans.</p>';
            });
    }
});