// frontend/js/upload_syllabus.js

document.addEventListener('DOMContentLoaded', () => {
    const syllabusUploadForm = document.getElementById('syllabusUploadForm');
    const uploadMessageDiv = document.getElementById('uploadMessage');
    const extractedContentDiv = document.getElementById('extractedContent');
    const extractedTextDiv = document.getElementById('extractedText');
    const detectedSubjectsDiv = document.getElementById('detectedSubjects');

    const planSettingsForm = document.getElementById('planSettingsForm');
    const extractedRawTextHidden = document.getElementById('extractedRawText');
    const planMessageDiv = document.getElementById('planMessage');

    const displayMessage = (message, type, targetDiv = uploadMessageDiv) => {
        targetDiv.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    };

    const uploadSyllabus = async (event) => {
        event.preventDefault();
        displayMessage('', 'info', uploadMessageDiv); // Clear previous messages
        extractedContentDiv.classList.add('d-none'); // Hide previous content

        const fileInput = document.getElementById('syllabusPdf');
        if (fileInput.files.length === 0) {
            displayMessage('Please select a PDF file to upload.', 'warning');
            return;
        }

        displayMessage('Uploading and extracting... Please wait.', 'info');

        const formData = new FormData(syllabusUploadForm); // Get all form data including the file
        
        try {
            const response = await fetch('backend/php/upload-syllabus-handler.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                displayMessage(result.message, 'success');
                extractedContentDiv.classList.remove('d-none');
                extractedTextDiv.textContent = result.data.extracted_text;
                detectedSubjectsDiv.textContent = result.data.detected_subjects_info; // Display raw or basic detected info
                extractedRawTextHidden.value = result.data.extracted_text; // Store raw text for plan generation
            } else {
                displayMessage(result.message, 'danger');
            }
        } catch (error) {
            console.error('Network error during syllabus upload:', error);
            displayMessage('Network error. Please try again later.', 'danger');
        }
    };

    const generatePlan = async (event) => {
        event.preventDefault();
        displayMessage('', 'info', planMessageDiv); // Clear previous messages
        displayMessage('Generating your study plan... This may take a moment.', 'info', planMessageDiv);

        const formData = new FormData(planSettingsForm); // Collect data from plan settings form
        // The extracted text is already in the hidden input 'extractedRawText'

        try {
            const response = await fetch('backend/php/generate-study-plan-handler.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                displayMessage(result.message, 'success', planMessageDiv);
                alert('Your study plan has been generated and saved!');
                // Optionally redirect to student dashboard or study plan view
                window.location.href = 'student_dashboard.php';
            } else {
                displayMessage(result.message, 'danger', planMessageDiv);
            }
        } catch (error) {
            console.error('Network error during plan generation:', error);
            displayMessage('Network error. Please try again later.', 'danger', planMessageDiv);
        }
    };

    syllabusUploadForm.addEventListener('submit', uploadSyllabus);
    planSettingsForm.addEventListener('submit', generatePlan);
});
