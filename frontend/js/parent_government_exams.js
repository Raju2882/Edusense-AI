// frontend/js/parent_government_exams.js

document.addEventListener('DOMContentLoaded', () => {
    const examsListDiv = document.getElementById('examsList');
    const studentNameDisplay = document.getElementById('studentNameDisplay'); // Assuming this exists or will be added dynamically

    // Function to fetch and render exam data
    const fetchAndRenderExams = async () => {
        examsListDiv.innerHTML = '<p class="text-center text-muted">Loading exam data...</p>'; // Show loading
        try {
            const response = await fetch(`backend/php/parent-exam-data.php`);
            const result = await response.json();

            if (result.success) {
                renderExams(result.data.exams);
                // Optionally update student name if the backend provided it
                // studentNameDisplay.textContent = result.data.student_name || 'Your Student';
            } else {
                examsListDiv.innerHTML = `<p class="text-center text-danger">Error: ${result.message}</p>`;
            }
        } catch (error) {
            console.error('Error fetching exam data:', error);
            examsListDiv.innerHTML = `<p class="text-center text-danger">Network error. Please try again later.</p>`;
        }
    };

    // Function to render exams into the DOM
    const renderExams = (exams) => {
        examsListDiv.innerHTML = ''; // Clear previous content

        if (exams.length === 0) {
            examsListDiv.innerHTML = '<p class="text-center text-muted">No government exams subscribed yet.</p>';
            return;
        }

        exams.forEach(exam => {
            const examCard = document.createElement('div');
            examCard.classList.add('card', 'exam-card');

            // Format exam date
            const examDate = exam.exam_date ? new Date(exam.exam_date).toLocaleDateString() : 'N/A';

            // Determine status badge class
            let statusClass = 'status-not-started';
            if (exam.preparation_status) {
                switch (exam.preparation_status.toLowerCase()) {
                    case 'in progress':
                        statusClass = 'status-in-progress';
                        break;
                    case 'completed':
                        statusClass = 'status-completed';
                        break;
                    case 'at risk':
                        statusClass = 'status-at-risk';
                        break;
                    case 'delayed':
                        statusClass = 'status-delayed';
                        break;
                    default:
                        statusClass = 'status-not-started';
                        break;
                }
            }

            examCard.innerHTML = `
                <div class="exam-card-header">
                    <h5 class="mb-0">${exam.exam_name}</h5>
                    <span class="preparation-status-badge ${statusClass}">${exam.preparation_status || 'Not Started'}</span>
                </div>
                <div class="exam-card-body">
                    <p><strong>Next Exam Date:</strong> ${examDate}</p>
                    <p><strong>Syllabus Guide:</strong> 
                        ${exam.syllabus_guide ? `<a href="${exam.syllabus_guide}" target="_blank">View Syllabus</a>` : 'N/A'}
                    </p>
                    <p><strong>Recommended Websites:</strong> 
                        ${exam.recommended_websites ? `<a href="${exam.recommended_websites}" target="_blank">Visit Websites</a>` : 'N/A'}
                    </p>
                    <p><strong>Recommended AI Tools:</strong> 
                        ${exam.recommended_ai_tools ? `<a href="${exam.recommended_ai_tools}" target="_blank">Explore Tools</a>` : 'N/A'}
                    </p>
                </div>
            `;
            examsListDiv.appendChild(examCard);
        });
    };

    // Initial fetch when the page loads
    fetchAndRenderExams();
});
