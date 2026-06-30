document.addEventListener('DOMContentLoaded', function() {
    const studyHoursCtx = document.getElementById('studyHoursChart')?.getContext('2d');
    const taskCompletionCtx = document.getElementById('taskCompletionChart')?.getContext('2d');

    if (!studyHoursCtx || !taskCompletionCtx) {
        return;
    }

    async function fetchChartData() {
        try {
            const response = await fetch('backend/php/get-chart-data.php');
            const result = await response.json();

            if (result.status === 'success') {
                const data = result.data;
                renderStudyHoursChart(data.labels, data.study_minutes);
                renderTaskCompletionChart(data.tasks_completed, data.tasks_missed);
            } else {
                console.error('Failed to fetch chart data:', result.message);
            }
        } catch (error) {
            console.error('Error fetching chart data:', error);
        }
    }

    function renderStudyHoursChart(labels, studyMinutes) {
        new Chart(studyHoursCtx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Study Minutes',
                    data: studyMinutes,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Minutes'
                        }
                    }
                }
            }
        });
    }

    function renderTaskCompletionChart(tasksCompletedData, tasksMissedData) {
        const totalCompleted = tasksCompletedData.reduce((a, b) => a + b, 0);
        const totalMissed = tasksMissedData.reduce((a, b) => a + b, 0);

        new Chart(taskCompletionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'Missed'],
                datasets: [{
                    data: [totalCompleted, totalMissed],
                    backgroundColor: [
                        'rgba(40, 167, 69, 0.7)',
                        'rgba(220, 53, 69, 0.7)'
                    ],
                    borderColor: [
                        'rgba(40, 167, 69, 1)',
                        'rgba(220, 53, 69, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(tooltipItem) {
                                return tooltipItem.label + ': ' + tooltipItem.raw;
                            }
                        }
                    }
                }
            }
        });
    }

    // Only fetch data if the productivity section is visible
    const productivitySection = document.getElementById('productivity-charts-section');
    const observer = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            fetchChartData();
            observer.disconnect(); // Fetch data only once
        }
    }, { threshold: 0.1 });

    if (productivitySection) {
        observer.observe(productivitySection);
    }
});
