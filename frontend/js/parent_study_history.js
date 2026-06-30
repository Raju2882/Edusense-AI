// frontend/js/parent_study_history.js

document.addEventListener('DOMContentLoaded', () => {
    const historyPeriodSelect = document.getElementById('historyPeriod');
    const studentNameDisplay = document.getElementById('studentNameDisplay');

    // Summary Card Elements
    const totalStudyTimeElem = document.getElementById('totalStudyTime');
    const tasksCompletedElem = document.getElementById('tasksCompleted');
    const tasksMissedElem = document.getElementById('tasksMissed');
    const completionRateElem = document.getElementById('completionRate');

    // Chart Contexts
    const ctxStudyTime = document.getElementById('studyTimeChart')?.getContext('2d');
    const ctxTasksPerformance = document.getElementById('tasksPerformanceChart')?.getContext('2d');
    const ctxFocusScore = document.getElementById('focusScoreChart')?.getContext('2d');
    const ctxDistractionScore = document.getElementById('distractionScoreChart')?.getContext('2d');

    // Chart Instances
    let studyTimeChart;
    let tasksPerformanceChart;
    let focusScoreChart;
    let distractionScoreChart;

    // Fetch and render data
    const fetchAndRenderHistory = async (period) => {
        // Reset summary cards and charts to loading state/empty
        totalStudyTimeElem.textContent = 'Loading...';
        tasksCompletedElem.textContent = 'Loading...';
        tasksMissedElem.textContent = 'Loading...';
        completionRateElem.textContent = 'Loading...';

        // Destroy existing charts
        if (studyTimeChart) studyTimeChart.destroy();
        if (tasksPerformanceChart) tasksPerformanceChart.destroy();
        if (focusScoreChart) focusScoreChart.destroy();
        if (distractionScoreChart) distractionScoreChart.destroy();

        try {
            const response = await fetch(`backend/php/parent-history-data.php?period=${period}`);
            const result = await response.json();

            if (result.success) {
                const data = result.data;
                console.log('History Data:', data);
                // Update student name if provided (though backend doesn't currently provide it)
                // studentNameDisplay.textContent = data.student_name || 'Your Student'; 
                renderSummaryCards(data.overall_summary);
                renderCharts(data);
            } else {
                console.error('Failed to fetch study history:', result.message);
                alert('Error fetching study history: ' + result.message);
                // Set to N/A or 0 if error
                totalStudyTimeElem.textContent = 'N/A';
                tasksCompletedElem.textContent = 'N/A';
                tasksMissedElem.textContent = 'N/A';
                completionRateElem.textContent = 'N/A';
            }
        } catch (error) {
            console.error('Network error fetching study history:', error);
            alert('Network error. Please try again later.');
            totalStudyTimeElem.textContent = 'N/A';
            tasksCompletedElem.textContent = 'N/A';
            tasksMissedElem.textContent = 'N/A';
            completionRateElem.textContent = 'N/A';
        }
    };

    const renderSummaryCards = (summary) => {
        totalStudyTimeElem.textContent = `${summary.total_study_hours} Hours`;
        tasksCompletedElem.textContent = summary.total_completed_tasks;
        tasksMissedElem.textContent = summary.total_missed_tasks;
        completionRateElem.textContent = `${summary.tasks_completion_percentage}%`;
    };

    const renderCharts = (data) => {
        const labels = data.labels;

        // Study Time Chart
        if (ctxStudyTime) {
            studyTimeChart = new Chart(ctxStudyTime, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Study Time (Hours)',
                        data: data.total_study_time,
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

        // Tasks Performance Chart
        if (ctxTasksPerformance) {
            tasksPerformanceChart = new Chart(ctxTasksPerformance, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Completed Tasks',
                            data: data.completed_tasks,
                            backgroundColor: 'rgba(40, 167, 69, 0.7)',
                            borderColor: 'rgba(40, 167, 69, 1)',
                            borderWidth: 1
                        },
                        {
                            label: 'Missed Tasks',
                            data: data.missed_tasks,
                            backgroundColor: 'rgba(220, 53, 69, 0.7)',
                            borderColor: 'rgba(220, 53, 69, 1)',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    scales: {
                        x: {
                            stacked: true,
                        },
                        y: {
                            beginAtZero: true,
                            stacked: true,
                            title: {
                                display: true,
                                text: 'Number of Tasks'
                            }
                        }
                    }
                }
            });
        }

        // Focus Score Chart
        if (ctxFocusScore) {
            focusScoreChart = new Chart(ctxFocusScore, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Focus Score',
                        data: data.focus_scores,
                        backgroundColor: 'rgba(255, 193, 7, 0.2)',
                        borderColor: 'rgba(255, 193, 7, 1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            title: {
                                display: true,
                                text: 'Score'
                            }
                        }
                    }
                }
            });
        }

        // Distraction Score Chart
        if (ctxDistractionScore) {
            distractionScoreChart = new Chart(ctxDistractionScore, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Distraction Score',
                        data: data.distraction_scores,
                        backgroundColor: 'rgba(23, 162, 184, 0.2)',
                        borderColor: 'rgba(23, 162, 184, 1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            title: {
                                display: true,
                                text: 'Score'
                            }
                        }
                    }
                }
            });
        }
    };

    // Event Listener for Period Selection
    historyPeriodSelect.addEventListener('change', (event) => {
        fetchAndRenderHistory(event.target.value);
    });

    // Initial fetch on page load with default period
    fetchAndRenderHistory(historyPeriodSelect.value);
});
