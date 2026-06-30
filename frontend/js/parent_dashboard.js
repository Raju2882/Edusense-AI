// frontend/js/parent_dashboard.js

document.addEventListener('DOMContentLoaded', () => {
    const parentDashboardContainer = document.querySelector('.parent-dashboard-container');
    if (!parentDashboardContainer) {
        console.error('Parent dashboard container not found.');
        return;
    }

    const dashboardDataSection = document.getElementById('studentDashboardData');

    // Initialize Chart.js contexts
    const ctxWeeklyStudy = document.getElementById('weeklyStudyChart')?.getContext('2d');
    const ctxFocusScore = document.getElementById('focusScoreChart')?.getContext('2d');

    const alertsList = document.getElementById('recent-alerts-list');

    let weeklyStudyChart;
    let focusScoreChart;

    const fetchDataAndRender = async (studentId = null) => {
        try {
            const url = `backend/php/parent-dashboard-data.php${studentId ? `?student_id=${studentId}` : ''}`;
            const response = await fetch(url);
            const result = await response.json();

            if (result.success) {
                const data = result.data;
                renderTodaySummary(data.today_summary);
                renderInsightCards(data.insight_cards);
                renderCharts(data.charts);
                renderAlerts(data.missed_alerts);
                renderWeeklySummary(data.weekly_summary);
                renderAIInsights(data.ai_insights);
                renderParentSuggestions(data.parent_suggestions);
                renderTaskSummary(data.task_summary);
            } else {
                console.error('Failed to fetch dashboard data:', result.message);
                if (dashboardDataSection) {
                    dashboardDataSection.innerHTML = `
                        <div class="alert alert-warning border-warning shadow-sm">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Unable to load student data: ${result.message}
                        </div>`;
                }
            }
        } catch (error) {
            console.error('Error fetching dashboard data:', error);
            if (dashboardDataSection) {
                dashboardDataSection.innerHTML = '<div class="alert alert-danger shadow-sm">Network error. Please check your connection.</div>';
            }
        }
    };

    const updateTextContent = (id, value) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
        }
    };

    const renderTodaySummary = (summary) => {
        console.log("renderTodaySummary received summary:", summary);
        if (!summary) return;
        updateTextContent('plannedStudyHours', summary.planned_study_hours);
        updateTextContent('completedStudyTime', summary.completed_study_time);
        updateTextContent('tasksDone', summary.tasks_done);
        updateTextContent('totalTasks', summary.total_tasks);

        const statusElement = document.getElementById('studyStatus');
        if (statusElement) {
            statusElement.textContent = summary.status;
            statusElement.className = ''; // Reset classes
            if (summary.status === 'Completed') {
                statusElement.classList.add('text-success');
            } else if (summary.status === 'In Progress') {
                statusElement.classList.add('text-warning');
            } else if (summary.status === 'Pending' || summary.status === 'No Plan') {
                statusElement.classList.add('text-muted');
            }
        }
    };

    const renderInsightCards = (insightCards) => {
        if (!insightCards) return;
        const totalCompleted = (parseInt(insightCards.tasks_completed_yesterday, 10) || 0) + (parseInt(insightCards.habits_completed_yesterday, 10) || 0);
        
        updateTextContent('activitiesCompletedYesterday', totalCompleted);
        updateTextContent('tasksUncompletedYesterday', insightCards.tasks_uncompleted_yesterday);
        updateTextContent('currentStreak', insightCards.streak_count);
        updateTextContent('moodIndicator', insightCards.mood_indicator);
        updateTextContent('distractionScore', insightCards.distraction_score);
    };

    const renderCharts = (charts) => {
        if (!charts) return;
        const ctxWeeklyStudy = document.getElementById('weeklyStudyChart')?.getContext('2d');
        if (weeklyStudyChart) weeklyStudyChart.destroy(); // Destroy previous chart instance

        if (ctxWeeklyStudy) {
            weeklyStudyChart = new Chart(ctxWeeklyStudy, {
                type: 'bar',
                data: {
                    labels: charts.weekly_study_time_labels,
                    datasets: [{
                        label: 'Study Time (Hours)',
                        data: charts.weekly_study_time_data,
                        backgroundColor: 'rgba(90, 155, 212, 0.7)',
                        borderColor: 'rgba(90, 155, 212, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Hours'
                            }
                        }
                    }
                }
            });
        }
        // Focus score chart is removed as per the new HTML, or needs to be added if still desired
    };

    const renderAlerts = (alerts) => {
        if (alertsList) {
            alertsList.innerHTML = ''; // Clear previous alerts
            if (alerts && alerts.length > 0) {
                alerts.forEach(alert => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item d-flex justify-content-between align-items-start';
                    li.innerHTML = `
                        <div class="ms-2 me-auto">
                            <div class="fw-bold">${alert.type.replace(/_/g, ' ')}</div>
                            ${alert.message}
                        </div>
                        <span class="badge bg-primary rounded-pill">${new Date(alert.created_at).toLocaleDateString()}</span>
                    `;
                    alertsList.appendChild(li);
                });
            } else {
                alertsList.innerHTML = '<li class="list-group-item">No new alerts.</li>';
            }
        }
    };

    const renderAIInsights = (aiInsights) => {
        const aiInsightsContent = document.getElementById('aiInsightsContent');
        if (aiInsightsContent) {
            aiInsightsContent.innerHTML = ''; // Clear previous insights
            if (aiInsights && aiInsights.length > 0) {
                aiInsights.forEach(insight => {
                    const p = document.createElement('p');
                    p.innerHTML = `<i class="fas fa-lightbulb me-2 text-info"></i>${insight}`;
                    aiInsightsContent.appendChild(p);
                });
            } else {
                aiInsightsContent.innerHTML = '<p>No specific AI insights available at this moment.</p>';
            }
        }
    };
    
    // Parent suggestions not explicitly in the new HTML, can be added if needed.
    const renderParentSuggestions = (suggestions) => {
        // Placeholder for future implementation if a dedicated section for parent suggestions is added.
        console.log("Parent Suggestions:", suggestions);
    };

    const renderTaskSummary = (taskSummary) => {
        const completedList = document.getElementById('completed-tasks-list');
        const incompleteList = document.getElementById('incomplete-tasks-list');

        if (completedList) {
            completedList.innerHTML = '';
            if (taskSummary && taskSummary.completed && taskSummary.completed.length > 0) {
                taskSummary.completed.forEach(task => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item';
                    li.textContent = task.title;
                    completedList.appendChild(li);
                });
            } else {
                completedList.innerHTML = '<li class="list-group-item">No completed tasks.</li>';
            }
        }

        if (incompleteList) {
            incompleteList.innerHTML = '';
            if (taskSummary && taskSummary.incomplete && taskSummary.incomplete.length > 0) {
                taskSummary.incomplete.forEach(task => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item';
                    li.textContent = task.title;
                    incompleteList.appendChild(li);
                });
            } else {
                incompleteList.innerHTML = '<li class="list-group-item">No incomplete tasks.</li>';
            }
        }
    };

    // Placeholder for renderWeeklySummary function
    const renderWeeklySummary = (weeklySummary) => {
        if (!weeklySummary) return;
        updateTextContent('weeklyTotalMinutes', weeklySummary.total_minutes || '--');
        updateTextContent('weeklyBestDay', weeklySummary.best_study_day || '--');
        updateTextContent('weeklyWeakestDay', weeklySummary.weakest_day || '--');
        updateTextContent('weeklyCurrentStreak', weeklySummary.streak || '--');
        updateTextContent('weeklyMotivationLevel', weeklySummary.motivation_level || 'N/A');
        updateTextContent('weeklyTopTopic', weeklySummary.top_practiced_topic || 'N/A');
    };

    const studentSelect = document.getElementById('studentSelect');
    if (studentSelect) {
        studentSelect.addEventListener('change', async (event) => {
            const selectedStudentId = event.target.value;
            // Update the URL to reflect the selected student without full page reload
            history.pushState({ student_id: selectedStudentId }, '', `?student_id=${selectedStudentId}`);
            // Fetch and render data for the newly selected student
            await fetchDataAndRender(selectedStudentId);
        });
    }

    // Initial fetch and render for the currently selected student (or default)
    const urlParams = new URLSearchParams(window.location.search);
    const initialStudentId = urlParams.get('student_id');
    fetchDataAndRender(initialStudentId);
});
